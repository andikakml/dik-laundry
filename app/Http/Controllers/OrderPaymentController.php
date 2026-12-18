<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Http\Requests\Payment\StoreOrderPaymentRequest;
use App\Http\Requests\Payment\VoidOrderPaymentRequest;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Services\PaymentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderPaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $search = trim((string) $request->query('search', ''));
        $method = trim((string) $request->query('method', ''));
        $status = trim((string) $request->query('status', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $baseQuery = OrderPayment::query()
            ->with(['order.customer:id,name,phone', 'receiver:id,name', 'voider:id,name'])
            ->when(! $isAdmin, fn ($q) => $q->where('received_by', $user->id))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('transaction_number', 'like', "%{$search}%")
                        ->orWhereHas('order', function ($orderQuery) use ($search) {
                            $orderQuery->where('order_number', 'like', "%{$search}%")
                                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                        });
                });
            })
            ->when($method !== '' && PaymentMethod::tryFrom($method) !== null, fn ($q) => $q->where('payment_method', $method))
            ->when($status !== '' && PaymentRecordStatus::tryFrom($status) !== null, fn ($q) => $q->where('status', $status))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('paid_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('paid_at', '<=', $dateTo));

        $validSummaryTotal = (clone $baseQuery)->valid()->sum('amount');

        $payments = $baseQuery
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('payments.index', [
            'payments' => $payments,
            'validSummaryTotal' => $validSummaryTotal,
            'isAdmin' => $isAdmin,
            'search' => $search,
            'method' => $method,
            'status' => $status,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'methods' => PaymentMethod::cases(),
            'statuses' => PaymentRecordStatus::cases(),
        ]);
    }

    public function store(StoreOrderPaymentRequest $request, Order $order): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $payment = $this->paymentService->recordPayment(
                order: $order,
                amount: (float) $validated['amount'],
                method: PaymentMethod::from($validated['payment_method']),
                actor: $request->user(),
                notes: $validated['notes'] ?? null,
                idempotencyKey: $validated['idempotency_key'] ?? null,
            );
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $formattedAmount = number_format((float) $payment->amount, 0, ',', '.');

        return redirect()->route('orders.show', $order)
            ->with('success', "Pembayaran {$payment->transaction_number} sebesar Rp{$formattedAmount} berhasil dicatat.");
    }

    public function void(VoidOrderPaymentRequest $request, OrderPayment $payment): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $voided = $this->paymentService->voidPayment(
                payment: $payment,
                reason: $validated['void_reason'],
                actor: $request->user(),
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Transaksi {$voided->transaction_number} berhasil dibatalkan dan saldo pesanan telah disesuaikan.");
    }
}
