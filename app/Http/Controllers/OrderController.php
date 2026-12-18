<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StatusStepKey;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Services\CustomerService;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use App\Services\WhatsAppService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly OrderStatusService $orderStatusService,
        private readonly WhatsAppService $whatsAppService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $statusKey = trim((string) $request->query('status', ''));
        $paymentStatus = trim((string) $request->query('payment_status', ''));
        $normalizedPhone = $search !== '' ? CustomerService::normalizePhone($search) : '';

        $orders = Order::query()
            ->with(['customer:id,name,phone', 'creator:id,name', 'service.statusSteps'])
            ->when($search !== '', function ($query) use ($search, $normalizedPhone) {
                $query->where(function ($subQuery) use ($search, $normalizedPhone) {
                    $subQuery->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($customerQuery) use ($search, $normalizedPhone) {
                            $customerQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");

                            if ($normalizedPhone !== '' && $normalizedPhone !== $search) {
                                $customerQuery->orWhere('phone', 'like', "%{$normalizedPhone}%");
                            }
                        });
                });
            })
            ->when($statusKey !== '' && StatusStepKey::tryFrom($statusKey) !== null, function ($query) use ($statusKey) {
                $query->where('current_status_key', $statusKey);
            })
            ->when($paymentStatus !== '' && PaymentStatus::tryFrom($paymentStatus) !== null, function ($query) use ($paymentStatus) {
                $query->where('payment_status', $paymentStatus);
            })
            ->latest('received_at')
            ->paginate(15)
            ->withQueryString();

        $statusCounts = Order::query()
            ->selectRaw('current_status_key, COUNT(*) as total')
            ->groupBy('current_status_key')
            ->pluck('total', 'current_status_key');

        $nextStepsMap = [];
        foreach ($orders as $order) {
            $nextStepsMap[$order->id] = $this->orderStatusService->getAvailableNextSteps($order)->first();
        }

        return view('orders.index', [
            'orders' => $orders,
            'nextStepsMap' => $nextStepsMap,
            'statusCounts' => $statusCounts,
            'totalOrdersCount' => (int) $statusCounts->sum(),
            'search' => $search,
            'statusKey' => $statusKey,
            'paymentStatus' => $paymentStatus,
            'statusKeys' => StatusStepKey::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $services = Service::query()
            ->active()
            ->with('statusSteps')
            ->orderBy('price_per_kg')
            ->get();

        $selectedCustomer = null;
        if ($request->filled('customer_id')) {
            $selectedCustomer = Customer::query()->find($request->integer('customer_id'));
        }

        $recentCustomers = Customer::query()
            ->latest()
            ->limit(8)
            ->get(['id', 'name', 'phone']);

        return view('orders.create', [
            'services' => $services,
            'selectedCustomer' => $selectedCustomer,
            'recentCustomers' => $recentCustomers,
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        try {
            $order = $this->orderService->createOrder(
                data: $request->validated(),
                actor: $request->user(),
            );
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat. Anda dapat langsung mengirim nota melalui WhatsApp.");
    }

    public function show(Order $order): View
    {
        $order->load([
            'customer',
            'service.statusSteps',
            'items',
            'statusHistories.changedBy',
            'payments.receiver',
            'payments.voider',
            'creator',
            'unpaidCompletionApprover',
        ]);

        return view('orders.show', [
            'order' => $order,
            'nextSteps' => $this->orderStatusService->getAvailableNextSteps($order),
            'paymentMethods' => PaymentMethod::cases(),
            'paymentIdempotencyKey' => (string) Str::uuid(),
            'pickupIdempotencyKey' => (string) Str::uuid(),
            'receiptWhatsappUrl' => $this->whatsAppService->buildReceiptUrl($order),
            'receiptPreviewText' => $this->whatsAppService->buildReceiptMessage($order),
            'readyWhatsappUrl' => $this->whatsAppService->buildReadyForPickupUrl($order),
            'completedWhatsappUrl' => $this->whatsAppService->buildCompletedUrl($order),
            'completedPreviewText' => $this->whatsAppService->buildCompletedMessage($order),
        ]);
    }
}
