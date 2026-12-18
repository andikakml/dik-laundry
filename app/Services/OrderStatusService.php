<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StatusStepKey;
use App\Models\Order;
use App\Models\ServiceStatusStep;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderStatusService
{
    public function __construct(
        private readonly ActivityLogService $activityLogService,
        private readonly PaymentService $paymentService,
    ) {}

    /**
     * @return Collection<int, ServiceStatusStep>
     */
    public function getAvailableNextSteps(Order $order): Collection
    {
        if ($order->current_status_key === StatusStepKey::Completed) {
            return collect();
        }

        $order->loadMissing('service.statusSteps');
        $steps = $order->service?->statusSteps ?? collect();

        if ($steps->isEmpty()) {
            return collect();
        }

        $currentSortOrder = $this->resolveCurrentSortOrder($order, $steps);

        return $steps
            ->filter(fn (ServiceStatusStep $step): bool => $step->sort_order > $currentSortOrder)
            ->values();
    }

    public function advanceStatus(
        Order $order,
        ServiceStatusStep $targetStep,
        User $actor,
        ?string $notes = null,
        ?string $unpaidApprovalReason = null,
    ): Order {
        return DB::transaction(function () use ($order, $targetStep, $actor, $notes, $unpaidApprovalReason): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with('service.statusSteps')
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($lockedOrder->current_status_key === StatusStepKey::Completed) {
                throw new DomainException('Pesanan sudah selesai dan tidak dapat diubah lagi.');
            }

            if ($targetStep->service_id !== $lockedOrder->service_id) {
                throw new DomainException('Tahapan status tidak sesuai dengan layanan pesanan ini.');
            }

            $steps = $lockedOrder->service?->statusSteps ?? collect();
            $currentSortOrder = $this->resolveCurrentSortOrder($lockedOrder, $steps);

            if ($targetStep->sort_order <= $currentSortOrder) {
                throw new DomainException('Perubahan status hanya diperbolehkan maju sesuai alur layanan.');
            }

            $now = now();
            $cleanNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;
            $cleanApprovalReason = $unpaidApprovalReason !== null && trim($unpaidApprovalReason) !== ''
                ? trim($unpaidApprovalReason)
                : null;

            $updateData = [
                'current_status_step_id' => $targetStep->id,
                'current_status_name' => $targetStep->name,
                'current_status_key' => $targetStep->step_key,
            ];

            // Record first time order reaches ready_for_pickup
            if ($targetStep->step_key === StatusStepKey::ReadyForPickup && $lockedOrder->ready_for_pickup_at === null) {
                $updateData['ready_for_pickup_at'] = $now;
            }

            // Enforce payment completion before marking completed unless Admin provides recorded approval
            if ($targetStep->step_key === StatusStepKey::Completed) {
                if ($lockedOrder->payment_status !== PaymentStatus::Paid) {
                    if (! $actor->isAdmin()) {
                        throw new DomainException('Pesanan belum lunas tidak dapat ditandai Selesai / Sudah Diambil. Lunasi pembayaran terlebih dahulu atau minta persetujuan khusus Admin.');
                    }

                    if ($cleanApprovalReason === null) {
                        throw new DomainException('Pesanan belum lunas. Sebagai Admin, wajib mengisi alasan persetujuan khusus untuk menyelesaikan pesanan.');
                    }

                    $updateData['unpaid_completion_approved_by'] = $actor->id;
                    $updateData['unpaid_completion_reason'] = $cleanApprovalReason;
                    $updateData['unpaid_completion_approved_at'] = $now;

                    $approvalNote = "Persetujuan khusus Admin (belum lunas): {$cleanApprovalReason}";
                    $cleanNotes = $cleanNotes ? "{$cleanNotes} | {$approvalNote}" : $approvalNote;
                }

                $updateData['completed_at'] = $now;
            }

            $previousStatusName = $lockedOrder->current_status_name;

            $lockedOrder->update($updateData);

            $lockedOrder->statusHistories()->create([
                'service_status_step_id' => $targetStep->id,
                'from_status_name' => $previousStatusName,
                'to_status_name' => $targetStep->name,
                'to_status_key' => $targetStep->step_key,
                'changed_by' => $actor->id,
                'notes' => $cleanNotes,
                'changed_at' => $now,
            ]);

            $this->activityLogService->log(
                action: 'order.status_updated',
                description: "Mengubah status pesanan {$lockedOrder->order_number}: {$previousStatusName} -> {$targetStep->name}.",
                subject: $lockedOrder,
                properties: [
                    'from' => $previousStatusName,
                    'to' => $targetStep->name,
                    'unpaid_approval' => $cleanApprovalReason,
                ],
                user: $actor,
            );

            return $lockedOrder->refresh()->load(['customer', 'service.statusSteps', 'items', 'statusHistories.changedBy']);
        });
    }

    public function completePickup(
        Order $order,
        User $actor,
        bool $settlePayment = false,
        ?PaymentMethod $paymentMethod = null,
        ?string $paymentNotes = null,
        ?string $pickupNotes = null,
        ?string $unpaidApprovalReason = null,
        ?string $idempotencyKey = null,
    ): Order {
        return DB::transaction(function () use (
            $order,
            $actor,
            $settlePayment,
            $paymentMethod,
            $paymentNotes,
            $pickupNotes,
            $unpaidApprovalReason,
            $idempotencyKey
        ): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with('service.statusSteps')
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($lockedOrder->current_status_key === StatusStepKey::Completed) {
                throw new DomainException('Pesanan sudah ditandai Selesai / Sudah Diambil.');
            }

            $completedStep = $lockedOrder->service?->statusSteps
                ->firstWhere('step_key', StatusStepKey::Completed);

            if (! $completedStep) {
                throw new DomainException('Tahapan Selesai / Sudah Diambil tidak ditemukan pada layanan ini.');
            }

            if ($settlePayment && (float) $lockedOrder->remaining_amount > 0) {
                if ($paymentMethod === null) {
                    throw new DomainException('Metode pembayaran wajib dipilih untuk melunasi tagihan saat pengambilan.');
                }

                $this->paymentService->recordPayment(
                    order: $lockedOrder,
                    amount: (float) $lockedOrder->remaining_amount,
                    method: $paymentMethod,
                    actor: $actor,
                    notes: $paymentNotes !== null && trim($paymentNotes) !== ''
                        ? trim($paymentNotes)
                        : 'Pelunasan saat pengambilan cucian',
                    idempotencyKey: $idempotencyKey,
                );

                $lockedOrder->refresh();
            }

            return $this->advanceStatus(
                order: $lockedOrder,
                targetStep: $completedStep,
                actor: $actor,
                notes: $pickupNotes,
                unpaidApprovalReason: $unpaidApprovalReason,
            );
        });
    }

    /**
     * @param  Collection<int, ServiceStatusStep>  $steps
     */
    private function resolveCurrentSortOrder(Order $order, Collection $steps): int
    {
        if ($order->current_status_step_id !== null) {
            $matched = $steps->firstWhere('id', $order->current_status_step_id);
            if ($matched) {
                return (int) $matched->sort_order;
            }
        }

        $matchedByKey = $steps->firstWhere('step_key', $order->current_status_key);

        return $matchedByKey ? (int) $matchedByKey->sort_order : 0;
    }
}
