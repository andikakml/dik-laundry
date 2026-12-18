<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $period = (string) $request->query('period', 'daily');
        if (! in_array($period, ['daily', 'weekly', 'monthly', 'custom'], true)) {
            $period = 'daily';
        }

        $date = $request->query('date') ? (string) $request->query('date') : now('Asia/Jakarta')->toDateString();
        $month = $request->query('month') ? (string) $request->query('month') : now('Asia/Jakarta')->format('Y-m');
        $dateFrom = $request->query('date_from') ? (string) $request->query('date_from') : now('Asia/Jakarta')->startOfMonth()->toDateString();
        $dateTo = $request->query('date_to') ? (string) $request->query('date_to') : now('Asia/Jakarta')->toDateString();

        $report = $this->reportService->buildReport($period, $date, $month, $dateFrom, $dateTo);

        return view('reports.index', [
            ...$report,
            'filters' => [
                'period' => $period,
                'date' => $date,
                'month' => $month,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $period = (string) $request->query('period', 'daily');
        $report = $this->reportService->buildReport(
            period: $period,
            date: $request->query('date') ? (string) $request->query('date') : null,
            month: $request->query('month') ? (string) $request->query('month') : null,
            dateFrom: $request->query('date_from') ? (string) $request->query('date_from') : null,
            dateTo: $request->query('date_to') ? (string) $request->query('date_to') : null,
        );

        $filename = 'laporan-keuangan-dik-laundry-'.now('Asia/Jakarta')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No. Transaksi',
                'Waktu Dibayar (WIB)',
                'Nomor Nota',
                'Pelanggan',
                'Metode Pembayaran',
                'Nominal (Rp)',
                'Penerima',
                'Catatan',
            ]);

            foreach ($report['payments'] as $payment) {
                fputcsv($handle, [
                    $payment->transaction_number,
                    $payment->paid_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                    $payment->order?->order_number ?? '-',
                    $payment->order?->customer?->name ?? '-',
                    $payment->payment_method->label(),
                    (float) $payment->amount,
                    $payment->receiver?->name ?? '-',
                    $payment->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
