<?php

namespace App\Http\Controllers;

use App\Models\AdminHandoff;
use App\Models\AdminTask;
use App\Services\NotificationService;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * V8-P3: shift handoffs.
 *
 * Submit: Admin + Super Admin (gate manage-admin-tasks), and only when the
 * author holds no pending task — they must complete it or pass it on first
 * (V8 decision C15, no override).
 *
 * Read: the last 24h sit on the homepage for every admin. Super Admin gets
 * the full history here, filterable by admin and date.
 */
class AdminHandoffController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'body' => 'required|string|max:5000',
        ]);

        $user = $request->user();

        // The block. Checked server-side as well as hidden in the UI.
        $pending = AdminTask::pendingCountFor((int) $user->id);

        if ($pending > 0) {
            return back()->with('error',
                'Handoff not submitted: you are still holding ' . $pending . ' pending '
                . \Illuminate\Support\Str::plural('task', $pending)
                . '. Complete it or pass it on to another admin first.');
        }

        $window = AdminHandoff::windowFor((int) $user->id);
        $totals = AdminHandoff::bookingTotals((int) $user->id, $window['from'], $window['to']);

        $handoff = AdminHandoff::create([
            'user_id'       => $user->id,
            'user_name'     => mb_substr((string) $user->name, 0, 255),
            'body'          => trim($data['body']),
            'window_from'   => $window['from'],
            'window_to'     => $window['to'],
            'shifts_booked' => $totals['shifts'],
            'hours_booked'  => $totals['hours'],
        ]);

        Audit::log('admin_handoff_submitted', AdminHandoff::class, (int) $handoff->id, null, $handoff->toArray(), $request);

        try {
            NotificationService::notify(
                'handoff',
                'Shift handoff from ' . $user->name,
                \Illuminate\Support\Str::limit(trim($data['body']), 200)
                    . ' — ' . $totals['shifts'] . ' ' . \Illuminate\Support\Str::plural('shift', $totals['shifts'])
                    . ' booked, ' . number_format($totals['hours'], 2) . ' hours.',
                route('home', [], false),
                ['admins']
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Handoff submitted.');
    }

    /** Super Admin only (route middleware): full history. */
    public function index(Request $request)
    {
        $filterUser = $request->filled('user') ? (int) $request->input('user') : null;
        $filterFrom = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : null;
        $filterTo   = $request->filled('to') ? Carbon::parse($request->input('to'))->endOfDay() : null;

        $handoffs = AdminHandoff::query()
            ->with('user:id,name')
            ->when($filterUser, fn ($q) => $q->where('user_id', $filterUser))
            ->when($filterFrom, fn ($q) => $q->where('created_at', '>=', $filterFrom))
            ->when($filterTo, fn ($q) => $q->where('created_at', '<=', $filterTo))
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('handoffs.index', [
            'handoffs'   => $handoffs,
            'admins'     => AdminTask::assignableUsers(),
            'filterUser' => $filterUser,
            'filterFrom' => $request->input('from'),
            'filterTo'   => $request->input('to'),
        ]);
    }

    /** Super Admin only (route middleware). */
    public function destroy(Request $request, AdminHandoff $adminHandoff)
    {
        $old = $adminHandoff->toArray();
        $id  = (int) $adminHandoff->id;

        $adminHandoff->delete();

        Audit::log('admin_handoff_deleted', AdminHandoff::class, $id, $old, null, $request);

        return back()->with('success', 'Handoff deleted.');
    }
}
