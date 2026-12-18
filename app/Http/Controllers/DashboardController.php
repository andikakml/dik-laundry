<?php

namespace App\Http\Controllers;

use App\Services\OperationalDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly OperationalDashboardService $dashboardService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return view('dashboard.index', $this->dashboardService->getDashboardData());
        }

        return view('dashboard.staff', $this->dashboardService->getStaffDashboardData($user));
    }
}
