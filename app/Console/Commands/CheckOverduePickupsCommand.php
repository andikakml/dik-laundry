<?php

namespace App\Console\Commands;

use App\Services\ActivityLogService;
use App\Services\OperationalDashboardService;
use Illuminate\Console\Command;

class CheckOverduePickupsCommand extends Command
{
    protected $signature = 'orders:check-overdue-pickups';

    protected $description = 'Periksa cucian siap diambil yang melewati batas hari pengingat dan catat ke log sistem.';

    public function handle(
        OperationalDashboardService $dashboardService,
        ActivityLogService $activityLogService,
    ): int {
        $threshold = $dashboardService->getReminderDaysThreshold();
        $overdue = $dashboardService->getOverduePickupOrders();
        $count = $overdue->count();

        if ($count > 0) {
            $orderNumbers = $overdue->pluck('order.order_number')->implode(', ');

            $activityLogService->log(
                action: 'reminder.overdue_pickups',
                description: "Pengingat harian: {$count} cucian siap diambil lebih dari {$threshold} hari ({$orderNumbers}).",
                properties: [
                    'count' => $count,
                    'threshold_days' => $threshold,
                    'order_numbers' => $overdue->pluck('order.order_number')->all(),
                ],
            );
        }

        $this->info("Ditemukan {$count} cucian belum diambil lebih dari {$threshold} hari.");

        return self::SUCCESS;
    }
}
