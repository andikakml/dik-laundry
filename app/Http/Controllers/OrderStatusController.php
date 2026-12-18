<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StatusStepKey;
use App\Http\Requests\Order\CompleteOrderPickupRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\ServiceStatusStep;
use App\Services\OrderStatusService;
use DomainException;
use Illuminate\Http\RedirectResponse;

class OrderStatusController extends Controller
{
    public function __construct(
        private readonly OrderStatusService $orderStatusService,
    ) {}

    public function update(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $validated = $request->validated();
        $targetStep = ServiceStatusStep::query()->findOrFail($validated['service_status_step_id']);

        if ($request->user()->isAdmin()) {
            $isUnpaidCompletionApproval = $targetStep->step_key === StatusStepKey::Completed
                && $order->payment_status !== PaymentStatus::Paid;

            if (! $isUnpaidCompletionApproval) {
                abort(403, 'Pembaruan status cucian operasional merupakan tugas Staff.');
            }
        }

        try {
            $updatedOrder = $this->orderStatusService->advanceStatus(
                order: $order,
                targetStep: $targetStep,
                actor: $request->user(),
                notes: $validated['notes'] ?? null,
                unpaidApprovalReason: $validated['unpaid_approval_reason'] ?? null,
            );
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        if ($request->boolean('return_back')) {
            return back()
                ->with('success', "Status {$updatedOrder->order_number} diperbarui menjadi \"{$updatedOrder->current_status_name}\".");
        }

        return redirect()->route('orders.show', $updatedOrder)
            ->with('success', "Status cucian berhasil diperbarui menjadi \"{$updatedOrder->current_status_name}\".")
            ->with('just_completed', $updatedOrder->current_status_key === StatusStepKey::Completed);
    }

    public function pickup(CompleteOrderPickupRequest $request, Order $order): RedirectResponse
    {
        $validated = $request->validated();
        $settlePayment = (bool) ($validated['settle_payment'] ?? false);

        if ($request->user()->isAdmin()) {
            $isUnpaidApproval = ! $settlePayment && $order->payment_status !== PaymentStatus::Paid;

            if (! $isUnpaidApproval) {
                abort(403, 'Serah terima dan pelunasan kasir merupakan tugas Staff.');
            }
        }
        $paymentMethod = isset($validated['payment_method'])
            ? PaymentMethod::from($validated['payment_method'])
            : null;

        try {
            $updatedOrder = $this->orderStatusService->completePickup(
                order: $order,
                actor: $request->user(),
                settlePayment: $settlePayment,
                paymentMethod: $paymentMethod,
                paymentNotes: $validated['payment_notes'] ?? null,
                pickupNotes: $validated['notes'] ?? null,
                unpaidApprovalReason: $validated['unpaid_approval_reason'] ?? null,
                idempotencyKey: $validated['idempotency_key'] ?? null,
            );
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $message = $settlePayment
            ? "Pembayaran dilunasi dan pesanan {$updatedOrder->order_number} berhasil ditandai Sudah Diambil."
            : "Pesanan {$updatedOrder->order_number} berhasil ditandai Sudah Diambil.";

        return redirect()->route('orders.show', $updatedOrder)
            ->with('success', $message)
            ->with('just_completed', true);
    }
}
