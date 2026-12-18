<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StatusStepKey;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private readonly CustomerService $customerService,
        private readonly PaymentService $paymentService,
        private readonly ActivityLogService $activityLogService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createOrder(array $data, User $actor): Order
    {
        return DB::transaction(function () use ($data, $actor): Order {
            $customer = $this->resolveCustomer($data, $actor);

            $service = Service::query()
                ->with('statusSteps')
                ->where('id', $data['service_id'])
                ->where('is_active', true)
                ->first();

            if (! $service) {
                throw new InvalidArgumentException('Layanan yang dipilih tidak aktif atau tidak ditemukan.');
            }

            $initialStep = $service->statusSteps->firstWhere('step_key', StatusStepKey::Received)
                ?? $service->statusSteps->first();

            if (! $initialStep) {
                throw new InvalidArgumentException('Layanan belum memiliki tahapan pengerjaan.');
            }

            $weightKg = round((float) $data['weight_kg'], 2);
            $pricePerKg = round((float) $service->price_per_kg, 2);
            $totalAmount = round($weightKg * $pricePerKg, 2);

            $receivedAt = now();
            $estimatedFinishAt = $receivedAt->copy()->addHours((int) $service->estimated_duration_hours);

            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'tracking_token' => $this->generateTrackingToken(),
                'customer_id' => $customer->id,
                'service_id' => $service->id,
                'service_name_snapshot' => $service->name,
                'price_per_kg_snapshot' => $pricePerKg,
                'estimated_duration_hours_snapshot' => (int) $service->estimated_duration_hours,
                'weight_kg' => $weightKg,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'remaining_amount' => $totalAmount,
                'payment_status' => PaymentStatus::Unpaid,
                'current_status_step_id' => $initialStep->id,
                'current_status_name' => $initialStep->name,
                'current_status_key' => $initialStep->step_key,
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                    ? trim((string) $data['notes'])
                    : null,
                'received_at' => $receivedAt,
                'estimated_finish_at' => $estimatedFinishAt,
                'created_by' => $actor->id,
            ]);

            $items = $data['items'] ?? [];
            foreach ($items as $item) {
                $itemName = trim((string) ($item['item_name'] ?? ''));
                $qty = (int) ($item['quantity'] ?? 0);

                if ($itemName !== '' && $qty > 0) {
                    $order->items()->create([
                        'item_name' => $itemName,
                        'quantity' => $qty,
                    ]);
                }
            }

            $order->statusHistories()->create([
                'service_status_step_id' => $initialStep->id,
                'from_status_name' => null,
                'to_status_name' => $initialStep->name,
                'to_status_key' => $initialStep->step_key,
                'changed_by' => $actor->id,
                'notes' => 'Pesanan diterima.',
                'changed_at' => $receivedAt,
            ]);

            $this->activityLogService->log(
                action: 'order.created',
                description: "Membuat pesanan {$order->order_number} untuk {$customer->name} ({$order->service_name_snapshot}, {$order->formatted_weight} kg).",
                subject: $order,
                properties: [
                    'order_number' => $order->order_number,
                    'total_amount' => (float) $order->total_amount,
                ],
                user: $actor,
            );

            $paymentOption = (string) ($data['payment_option'] ?? 'later');
            if ($paymentOption === 'full') {
                $this->paymentService->recordPayment(
                    order: $order,
                    amount: (float) $order->total_amount,
                    method: PaymentMethod::from((string) $data['initial_payment_method']),
                    actor: $actor,
                    notes: $data['initial_payment_notes'] ?? 'Pembayaran lunas saat masuk',
                );
            }

            return $order->refresh()->load(['customer', 'service', 'items', 'statusHistories.changedBy', 'payments']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveCustomer(array $data, User $actor): Customer
    {
        if (($data['customer_mode'] ?? 'existing') === 'new') {
            return $this->customerService->findOrCreateByPhone(
                name: (string) $data['new_customer_name'],
                rawPhone: (string) $data['new_customer_phone'],
                actor: $actor,
            );
        }

        return Customer::query()->findOrFail($data['customer_id']);
    }

    private function generateOrderNumber(): string
    {
        $datePrefix = 'DIK-'.now()->format('Ymd').'-';

        $latest = Order::withTrashed()
            ->where('order_number', 'like', $datePrefix.'%')
            ->lockForUpdate()
            ->orderByDesc('order_number')
            ->value('order_number');

        $nextNumber = 1;
        if (is_string($latest)) {
            $suffix = (int) substr($latest, strlen($datePrefix));
            $nextNumber = $suffix + 1;
        }

        return $datePrefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    private function generateTrackingToken(): string
    {
        do {
            $token = bin2hex(random_bytes(20));
        } while (Order::withTrashed()->where('tracking_token', $token)->exists());

        return $token;
    }
}
