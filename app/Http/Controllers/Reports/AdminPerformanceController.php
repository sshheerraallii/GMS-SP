<?php

namespace App\Http\Controllers\Reports;

use App\Exports\AdminPerformanceExport;
use App\Http\Controllers\Controller;
use App\Services\AdminPerformanceReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * V8-P4: Admin Staff's Performance Report — every admin side by side, one
 * Monday-to-Sunday week at a time. Super Admin only (route middleware).
 *
 * An admin sees their own copy on the homepage instead.
 */
class AdminPerformanceController extends Controller
{
    public function index(Request $request)
    {
        $week = AdminPerformanceReport::week($request->input('week'));
        $rows = AdminPerformanceReport::rows($week);

        $openUserId = $request->filled('user') ? (int) $request->input('user') : null;
        $open       = null;

        if ($openUserId) {
            $open = [
                'user_id'  => $openUserId,
                'name'     => $rows->firstWhere('user_id', $openUserId)['name'] ?? ('User #' . $openUserId),
                'bookings' => AdminPerformanceReport::bookings($openUserId, $week),
                'done'     => AdminPerformanceReport::taskEvents($openUserId, $week, 'completed'),
                'passed'   => AdminPerformanceReport::taskEvents($openUserId, $week, 'passed_on'),
                'received' => AdminPerformanceReport::taskEvents($openUserId, $week, 'passed_on', 'target'),
                'handoffs' => AdminPerformanceReport::handoffs($openUserId, $week),
            ];
        }

        return view('reports.admin-performance.index', [
            'week'   => $week,
            'rows'   => $rows,
            'totals' => AdminPerformanceReport::totals($rows),
            'open'   => $open,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $week = AdminPerformanceReport::week($request->input('week'));
        $rows = AdminPerformanceReport::rows($week);

        $name = 'admin-performance-' . $week['from']->format('Y-m-d') . '.xlsx';

        return Excel::download(new AdminPerformanceExport($rows, $week['label']), $name);
    }

    public function exportPdf(Request $request)
    {
        $week = AdminPerformanceReport::week($request->input('week'));
        $rows = AdminPerformanceReport::rows($week);

        $pdf = Pdf::loadView('reports.admin-performance.pdf', [
            'week'   => $week,
            'rows'   => $rows,
            'totals' => AdminPerformanceReport::totals($rows),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('admin-performance-' . $week['from']->format('Y-m-d') . '.pdf');
    }
}
