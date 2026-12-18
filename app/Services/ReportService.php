<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderPayment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * @return array{period: string, label: string, start: CarbonImmutable, end: CarbonImmutable}
     */
    public function resolveDateRange(
        string $period,
        ?string $date = null,
        ?string $month = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): array {
        $tz = 'Asia/Jakarta';
        $now = CarbonImmutable::now($tz);

        return match ($period) {
            'weekly' => (function () use ($date, $now, $tz): array {
                $anchor = $this->parseDate($date, $now, $tz);
                $start = $anchor->startOfWeek();
                $end = $anchor->endOfWeek();

                return [
                    'period' => 'weekly',
                    'label' => 'Mingguan ('.$start->translatedFormat('d M Y').' - '.$end->translatedFormat('d M Y').')',
                    'start' => $start,
                    'end' => $end,
                ];
            })(),
            'monthly' => (function () use ($month, $now, $tz): array {
                try {
                    $parsed = $month
                        ? CarbonImmutable::createFromFormat('Y-m', $month, $tz)->startOfMonth()
                        : $now->startOfMonth();
                } catch (\Throwable) {
                    $parsed = $now->startOfMonth();
                }

                return [
                    'period' => 'monthly',
                    'label' => 'Bulanan ('.$parsed->translatedFormat('F Y').')',
                    'start' => $parsed->startOfMonth(),
                    'end' => $parsed->endOfMonth(),
                ];
            })(),
            'custom' => (function () use ($dateFrom, $dateTo, $now, $tz): array {
                $start = $this->parseDate($dateFrom, $now->startOfMonth(), $tz)->startOfDay();
                $end = $this->parseDate($dateTo, $now, $tz)->endOfDay();

                if ($end->lessThan($start)) {
                    [$start, $end] = [$end->startOfDay(), $start->endOfDay()];
                }

                return [
                    'period' => 'custom',
                    'label' => 'Rentang '.$start->translatedFormat('d M Y').' - '.$end->translatedFormat('d M Y'),
                    'start' => $start,
                    'end' => $end,
                ];
            })(),
            default => (function () use ($date, $now, $tz): array {
                $anchor = $this->parseDate($date, $now, $tz);

                return [
                    'period' => 'daily',
                    'label' => 'Harian ('.$anchor->translatedFormat('d F Y').')',
                    'start' => $anchor->startOfDay(),
                    'end' => $anchor->endOfDay(),
                ];
            })(),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function buildReport(
        string $period = 'daily',
        ?string $date = null,
        ?string $month = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): array {
        $range = $this->resolveDateRange($period, $date, $month, $dateFrom, $dateTo);
        $start = $range['start'];
        $end = $range['end'];

        // 1. CASH FLOW REPORT (strictly based on valid order_payments.paid_at)
        $payments = OrderPayment::query()
            ->valid()
            ->with(['order.customer:id,name,phone', 'receiver:id,name'])
            ->whereBetween('paid_at', [$start, $end])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        $cashTotal = round((float) $payments->where('payment_method', PaymentMethod::Cash)->sum('amount'), 2);
        $qrisTotal = round((float) $payments->where('payment_method', PaymentMethod::Qris)->sum('amount'), 2);
        $transferTotal = round((float) $payments->where('payment_method', PaymentMethod::BankTransfer)->sum('amount'), 2);
        $totalIncome = round($cashTotal + $qrisTotal + $transferTotal, 2);

        $dailyCashflowBreakdown = $this->buildDailyCashflowBreakdown($payments);

        // 2. ORDER BILLING / TURNOVER REPORT (strictly separated from cashflow, based on orders.received_at)
        $ordersInPeriod = Order::query()
            ->whereBetween('received_at', [$start, $end])
            ->get(['id', 'weight_kg', 'total_amount', 'paid_amount', 'remaining_amount']);

        $orderSummary = [
            'order_count' => $ordersInPeriod->count(),
            'total_weight_kg' => round((float) $ordersInPeriod->sum('weight_kg'), 2),
            'total_billing' => round((float) $ordersInPeriod->sum('total_amount'), 2),
            'period_remaining' => round((float) $ordersInPeriod->sum('remaining_amount'), 2),
        ];

        // 3. ACCOUNTS RECEIVABLE (PIUTANG) — all currently unpaid/partial orders
        $receivableOrders = Order::query()
            ->with('customer:id,name,phone')
            ->whereIn('payment_status', [PaymentStatus::Unpaid, PaymentStatus::Partial])
            ->where('remaining_amount', '>', 0)
            ->orderBy('received_at')
            ->get();

        $totalReceivables = round((float) $receivableOrders->sum('remaining_amount'), 2);

        return [
            'range' => $range,
            'cashflow' => [
                'total_income' => $totalIncome,
                'cash' => $cashTotal,
                'qris' => $qrisTotal,
                'bank_transfer' => $transferTotal,
                'transaction_count' => $payments->count(),
            ],
            'dailyBreakdown' => $dailyCashflowBreakdown,
            'payments' => $payments,
            'orderSummary' => $orderSummary,
            'receivableOrders' => $receivableOrders,
            'totalReceivables' => $totalReceivables,
        ];
    }

    /**
     * @param  Collection<int, OrderPayment>  $payments
     * @return Collection<int, array<string, mixed>>
     */
    private function buildDailyCashflowBreakdown(Collection $payments): Collection
    {
        return $payments
            ->groupBy(fn (OrderPayment $p): string => $p->paid_at->timezone('Asia/Jakarta')->format('Y-m-d'))
            ->sortKeysDesc()
            ->map(function (Collection $dayPayments, string $dateKey): array {
                $cash = round((float) $dayPayments->where('payment_method', PaymentMethod::Cash)->sum('amount'), 2);
                $qris = round((float) $dayPayments->where('payment_method', PaymentMethod::Qris)->sum('amount'), 2);
                $transfer = round((float) $dayPayments->where('payment_method', PaymentMethod::BankTransfer)->sum('amount'), 2);

                return [
                    'date_key' => $dateKey,
                    'date_label' => CarbonImmutable::createFromFormat('Y-m-d', $dateKey, 'Asia/Jakarta')->translatedFormat('d F Y'),
                    'cash' => $cash,
                    'qris' => $qris,
                    'bank_transfer' => $transfer,
                    'total' => round($cash + $qris + $transfer, 2),
                    'count' => $dayPayments->count(),
                ];
            })
            ->values();
    }

    private function parseDate(?string $raw, CarbonImmutable $fallback, string $tz): CarbonImmutable
    {
        if (! $raw) {
            return $fallback;
        }

        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $raw, $tz);
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
