<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\View\View;

class PublicTrackingController extends Controller
{
    public function show(string $token): View
    {
        $order = Order::query()
            ->where('tracking_token', $token)
            ->with([
                'customer:id,name',
                'service.statusSteps',
                'statusHistories' => fn ($query) => $query
                    ->select(['id', 'order_id', 'service_status_step_id', 'from_status_name', 'to_status_name', 'to_status_key', 'changed_at'])
                    ->orderBy('changed_at')
                    ->orderBy('id'),
            ])
            ->firstOrFail();

        return view('tracking.show', [
            'order' => $order,
            'businessName' => Setting::getValue('business_name', 'Dik-Laundry'),
            'businessAddress' => Setting::getValue('business_address', ''),
        ]);
    }
}
