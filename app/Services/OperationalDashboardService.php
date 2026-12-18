<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StatusStepKey;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class OperationalDashboardService
{
    public function __construct(
        private readonly WhatsAppService $whatsAppService,
        private readonly OrderStatusService $orderStatusService,
    ) {}

    public function getReminderDaysThreshold(): int
    {
        $days = (int) Setting::getValue('pickup_reminder_days', 3);

        return max(1, $days);
    }

    /**
     * @return Collection<int, array{order: Order, waiting_days: int, whatsapp_url: string}>
     */
    public function getOverduePickupOrders(?int $limit = null): Collection
    {
        $thresholdDays = $this->getReminderDaysThreshold();
        $now = CarbonImmutable::now('Asia/Jakarta');
        $cutoff = $now->subDays($thresholdDays);

        $query = Order::query()
            ->with('customer:id,name,phone')
            ->where('current_status_key', StatusStepKey::ReadyForPickup)
            ->whereNotNull('ready_for_pickup_at')
            ->where('ready_for_pickup_at', '<=', $cutoff)
            ->orderBy('ready_for_pickup_at');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()->map(function (Order $order) use ($now): array {
            $readyAt = $order->ready_for_pickup_at->timezone('Asia/Jakarta');
            $waitingDays = (int) floor($readyAt->diffInDays($now));

            return [
                'order' => $order,
                'waiting_days' => $waitingDays,
                'whatsapp_url' => $this->whatsAppService->buildPickupReminderUrl($order, $waitingDays),
            ];
        });
    }

    public function countOverduePickupOrders(): int
    {
        $thresholdDays = $this->getReminderDaysThreshold();
        $cutoff = CarbonImmutable::now('Asia/Jakarta')->subDays($thresholdDays);

        return Order::query()
            ->where('current_status_key', StatusStepKey::ReadyForPickup)
            ->whereNotNull('ready_for_pickup_at')
            ->where('ready_for_pickup_at', '<=', $cutoff)
            ->count();
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardData(): array
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $todayStart = $now->startOfDay();
        $todayEnd = $now->endOfDay();

        $reminderDays = $this->getReminderDaysThreshold();
        $overdueOrders = $this->getOverduePickupOrders();

        $todayOrdersCount = Order::query()
            ->whereBetween('received_at', [$todayStart, $todayEnd])
            ->count();

        $inProcessCount = Order::query()
            ->whereIn('current_status_key', [StatusStepKey::Received, StatusStepKey::Process])
            ->count();

        $readyForPickupCount = Order::query()
            ->where('current_status_key', StatusStepKey::ReadyForPickup)
            ->count();

        $unpaidOrdersCount = Order::query()
            ->whereIn('payment_status', [PaymentStatus::Unpaid, PaymentStatus::Partial])
            ->count();

        $todayPayments = OrderPayment::query()
            ->valid()
            ->whereBetween('paid_at', [$todayStart, $todayEnd])
            ->get(['amount', 'payment_method']);

        $todayIncome = round((float) $todayPayments->sum('amount'), 2);

        $paymentMethodSummary = collect(PaymentMethod::cases())->map(function (PaymentMethod $method) use ($todayPayments): array {
            $filtered = $todayPayments->where('payment_method', $method);

            return [
                'method' => $method,
                'label' => $method->label(),
                'count' => $filtered->count(),
                'total' => round((float) $filtered->sum('amount'), 2),
            ];
        });

        // 7-day daily income chart (Asia/Jakarta)
        $chartStart = $now->subDays(6)->startOfDay();
        $weekPayments = OrderPayment::query()
            ->valid()
            ->whereBetween('paid_at', [$chartStart, $todayEnd])
            ->get(['amount', 'paid_at']);

        $groupedByDate = $weekPayments->groupBy(
            fn (OrderPayment $p): string => $p->paid_at->timezone('Asia/Jakarta')->format('Y-m-d')
        );

        $dailyIncomeChart = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = $now->subDays($i);
            $dateKey = $date->format('Y-m-d');
            $dayTotal = isset($groupedByDate[$dateKey])
                ? round((float) $groupedByDate[$dateKey]->sum('amount'), 2)
                : 0.0;

            $dailyIncomeChart->push([
                'date' => $dateKey,
                'label' => $date->translatedFormat('d M'),
                'day_short' => $date->translatedFormat('D'),
                'total' => $dayTotal,
            ]);
        }

        $maxChartIncome = max(1.0, (float) $dailyIncomeChart->max('total'));

        $recentOrders = Order::query()
            ->with('customer:id,name,phone')
            ->latest('received_at')
            ->limit(6)
            ->get();

        $recentActivities = ActivityLog::query()
            ->with('user:id,name,role')
            ->latest('created_at')
            ->limit(8)
            ->get();

        return [
            'isAdminView' => true,
            'reminderDays' => $reminderDays,
            'stats' => [
                'today_orders' => $todayOrdersCount,
                'in_process' => $inProcessCount,
                'ready_for_pickup' => $readyForPickupCount,
                'overdue_pickup' => $overdueOrders->count(),
                'today_income' => $todayIncome,
                'unpaid_orders' => $unpaidOrdersCount,
            ],
            'overdueOrders' => $overdueOrders,
            'paymentMethodSummary' => $paymentMethodSummary,
            'dailyIncomeChart' => $dailyIncomeChart,
            'maxChartIncome' => $maxChartIncome,
            'recentOrders' => $recentOrders,
            'recentActivities' => $recentActivities,
        ];
    }

    /**
     * Operational workbench data tailored for Staff (no store-wide financial charts or all-staff audit logs).
     *
     * @return array<string, mixed>
     */
    public function getStaffDashboardData(User $staff): array
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $todayStart = $now->startOfDay();
        $todayEnd = $now->endOfDay();

        $reminderDays = $this->getReminderDaysThreshold();
        $overdueOrders = $this->getOverduePickupOrders();

        $todayOrdersCount = Order::query()
            ->whereBetween('received_at', [$todayStart, $todayEnd])
            ->count();

        $inProcessCount = Order::query()
            ->whereIn('current_status_key', [StatusStepKey::Received, StatusStepKey::Process])
            ->count();

        $readyForPickupCount = Order::query()
            ->where('current_status_key', StatusStepKey::ReadyForPickup)
            ->count();

        $unpaidOrdersCount = Order::query()
            ->whereIn('payment_status', [PaymentStatus::Unpaid, PaymentStatus::Partial])
            ->count();

        $activeQueueOrders = Order::query()
            ->with(['customer:id,name,phone', 'service.statusSteps'])
            ->whereIn('current_status_key', [
                StatusStepKey::Received,
                StatusStepKey::Process,
                StatusStepKey::ReadyForPickup,
            ])
            ->orderByRaw("CASE WHEN current_status_key = 'ready_for_pickup' THEN 0 WHEN current_status_key = 'received' THEN 1 ELSE 2 END")
            ->orderBy('estimated_finish_at')
            ->limit(10)
            ->get()
            ->map(function (Order $order): array {
                $nextStep = $this->orderStatusService->getAvailableNextSteps($order)->first();

                return [
                    'order' => $order,
                    'next_step' => $nextStep,
                    'ready_whatsapp_url' => $order->current_status_key === StatusStepKey::ReadyForPickup
                        ? $this->whatsAppService->buildReadyForPickupUrl($order)
                        : null,
                ];
            });

        $myTodayPayments = OrderPayment::query()
            ->valid()
            ->with('order.customer:id,name')
            ->where('received_by', $staff->id)
            ->whereBetween('paid_at', [$todayStart, $todayEnd])
            ->orderByDesc('paid_at')
            ->limit(6)
            ->get();

        $myTodayIncome = round((float) OrderPayment::query()
            ->valid()
            ->where('received_by', $staff->id)
            ->whereBetween('paid_at', [$todayStart, $todayEnd])
            ->sum('amount'), 2);

        return [
            'isAdminView' => false,
            'reminderDays' => $reminderDays,
            'stats' => [
                'today_orders' => $todayOrdersCount,
                'in_process' => $inProcessCount,
                'ready_for_pickup' => $readyForPickupCount,
                'overdue_pickup' => $overdueOrders->count(),
                'unpaid_orders' => $unpaidOrdersCount,
                'my_today_income' => $myTodayIncome,
            ],
            'overdueOrders' => $overdueOrders,
            'activeQueueOrders' => $activeQueueOrders,
            'myTodayPayments' => $myTodayPayments,
        ];
    }
}
