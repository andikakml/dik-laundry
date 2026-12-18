<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private readonly ActivityLogService $activityLogService,
    ) {}

    public function recordPayment(
        Order $order,
        float $amount,
        PaymentMethod $method,
        User $actor,
        ?string $notes = null,
        ?string $idempotencyKey = null,
    ): OrderPayment {
        return DB::transaction(function () use ($order, $amount, $method, $actor, $notes, $idempotencyKey): OrderPayment {
            $cleanKey = $idempotencyKey !== null && trim($idempotencyKey) !== ''
                ? trim($idempotencyKey)
                : null;

            if ($cleanKey !== null) {
                $existing = OrderPayment::query()
                    ->where('idempotency_key', $cleanKey)
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $normalizedAmount = round($amount, 2);
            if ($normalizedAmount <= 0) {
                throw new DomainException('Nominal pembayaran harus lebih besar dari Rp0.');
            }

            $validPaidSum = round((float) $lockedOrder->payments()->valid()->sum('amount'), 2);
            $totalAmount = round((float) $lockedOrder->total_amount, 2);
            $currentRemaining = round(max(0, $totalAmount - $validPaidSum), 2);

            if ($currentRemaining <= 0) {
                throw new DomainException('Pesanan ini sudah lunas.');
            }

            if ($normalizedAmount > $currentRemaining) {
                $formattedRemaining = number_format($currentRemaining, 0, ',', '.');
                throw new DomainException("Nominal pembayaran melebihi sisa tagihan (Rp{$formattedRemaining}).");
            }

            if ($normalizedAmount < $currentRemaining) {
                $formattedRemaining = number_format($currentRemaining, 0, ',', '.');
                throw new DomainException("Pembayaran harus dilakukan lunas penuh sebesar Rp{$formattedRemaining}.");
            }

            $payment = OrderPayment::query()->create([
                'transaction_number' => $this->generateTransactionNumber(),
                'order_id' => $lockedOrder->id,
                'amount' => $normalizedAmount,
                'payment_method' => $method,
                'paid_at' => now(),
                'received_by' => $actor->id,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'status' => PaymentRecordStatus::Valid,
                'idempotency_key' => $cleanKey,
            ]);

            $this->recalculateOrderPaymentSummary($lockedOrder);

            $formattedAmount = number_format($normalizedAmount, 0, ',', '.');
            $this->activityLogService->log(
                action: 'payment.recorded',
                description: "Mencatat pembayaran {$payment->transaction_number} sebesar Rp{$formattedAmount} ({$method->label()}) untuk nota {$lockedOrder->order_number}.",
                subject: $payment,
                properties: [
                    'order_id' => $lockedOrder->id,
                    'order_number' => $lockedOrder->order_number,
                    'amount' => $normalizedAmount,
                    'payment_method' => $method->value,
                    'payment_status' => $lockedOrder->payment_status->value,
                ],
                user: $actor,
            );

            return $payment->load(['order', 'receiver']);
        });
    }

    public function voidPayment(OrderPayment $payment, string $reason, User $actor): OrderPayment
    {
        if (! $actor->isAdmin()) {
            throw new DomainException('Hanya Admin yang dapat membatalkan transaksi pembayaran.');
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new DomainException('Alasan pembatalan transaksi wajib diisi.');
        }

        return DB::transaction(function () use ($payment, $cleanReason, $actor): OrderPayment {
            /** @var OrderPayment $lockedPayment */
            $lockedPayment = OrderPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status === PaymentRecordStatus::Voided) {
                throw new DomainException('Transaksi pembayaran ini sudah dibatalkan sebelumnya.');
            }

            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($lockedPayment->order_id);

            $lockedPayment->update([
                'status' => PaymentRecordStatus::Voided,
                'voided_by' => $actor->id,
                'voided_at' => now(),
                'void_reason' => $cleanReason,
            ]);

            $this->recalculateOrderPaymentSummary($lockedOrder);

            $formattedAmount = number_format((float) $lockedPayment->amount, 0, ',', '.');
            $this->activityLogService->log(
                action: 'payment.voided',
                description: "Membatalkan transaksi {$lockedPayment->transaction_number} (Rp{$formattedAmount}) pada nota {$lockedOrder->order_number}. Alasan: {$cleanReason}",
                subject: $lockedPayment,
                properties: [
                    'order_id' => $lockedOrder->id,
                    'order_number' => $lockedOrder->order_number,
                    'amount' => (float) $lockedPayment->amount,
                    'void_reason' => $cleanReason,
                ],
                user: $actor,
            );

            return $lockedPayment->refresh()->load(['order', 'receiver', 'voider']);
        });
    }

    private function recalculateOrderPaymentSummary(Order $order): void
    {
        $paidAmount = round((float) $order->payments()->valid()->sum('amount'), 2);
        $totalAmount = round((float) $order->total_amount, 2);
        $remainingAmount = round(max(0, $totalAmount - $paidAmount), 2);

        $status = match (true) {
            $paidAmount <= 0 => PaymentStatus::Unpaid,
            $remainingAmount <= 0 => PaymentStatus::Paid,
            default => PaymentStatus::Partial,
        };

        $order->update([
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'payment_status' => $status,
        ]);
    }

    private function generateTransactionNumber(): string
    {
        $prefix = 'PAY-'.now()->format('Ymd').'-';

        $latest = OrderPayment::query()
            ->where('transaction_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('transaction_number')
            ->value('transaction_number');

        $nextNumber = 1;
        if (is_string($latest)) {
            $suffix = (int) substr($latest, strlen($prefix));
            $nextNumber = $suffix + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
