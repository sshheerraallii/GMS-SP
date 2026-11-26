<?php

namespace App\Http\Controllers;

use App\Models\AdminTask;
use App\Models\AdminTaskEvent;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * V8-P2: pending admin tasks.
 *
 * Create and assign: Admin + Super Admin (gate manage-admin-tasks).
 * Complete: requires a note. Pass on: requires a target admin and a reason.
 * Reopen / edit / delete: Super Admin only (route middleware).
 *
 * Every action is written to admin_task_events, which is what the weekly
 * performance report counts.
 */
class AdminTaskController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'body'                => 'required|string|max:2000',
            'assigned_to_user_id' => 'required|integer|exists:users,id',
        ]);

        if (!AdminTask::isAssignable((int) $data['assigned_to_user_id'])) {
            return back()->with('error', 'Not saved: a task can only be assigned to an Admin or Super Admin.');
        }

        $task = DB::transaction(function () use ($data) {
            $task = AdminTask::create([
                'body'                => trim($data['body']),
                'assigned_to_user_id' => (int) $data['assigned_to_user_id'],
                'created_by_user_id'  => auth()->id(),
                'status'              => AdminTask::PENDING,
            ]);

            AdminTaskEvent::record($task->id, 'created', null, (int) $data['assigned_to_user_id']);

            return $task;
        });

        Audit::log('admin_task_created', AdminTask::class, (int) $task->id, null, $task->toArray(), $request);

        return back()->with('success', 'Task created and assigned to ' . ($task->assignee?->name ?? 'the admin') . '.');
    }

    public function complete(Request $request, AdminTask $adminTask)
    {
        $data = $request->validate([
            'completion_note' => 'required|string|max:2000',
        ]);

        if (!$adminTask->isPending()) {
            return back()->with('error', 'That task is already completed.');
        }

        $old = $adminTask->toArray();

        DB::transaction(function () use ($adminTask, $data) {
            $adminTask->update([
                'status'               => AdminTask::COMPLETED,
                'completion_note'      => trim($data['completion_note']),
                'completed_by_user_id' => auth()->id(),
                'completed_at'         => now(),
            ]);

            AdminTaskEvent::record($adminTask->id, 'completed', trim($data['completion_note']));
        });

        Audit::log('admin_task_completed', AdminTask::class, (int) $adminTask->id, $old, $adminTask->fresh()->toArray(), $request);

        return back()->with('success', 'Task completed.');
    }

    public function passOn(Request $request, AdminTask $adminTask)
    {
        $data = $request->validate([
            'to_user_id' => 'required|integer|exists:users,id',
            'reason'     => 'required|string|max:2000',
        ]);

        $to = (int) $data['to_user_id'];

        if (!$adminTask->isPending()) {
            return back()->with('error', 'That task is completed — it cannot be passed on.');
        }

        if (!AdminTask::isAssignable($to)) {
            return back()->with('error', 'Not passed on: a task can only be assigned to an Admin or Super Admin.');
        }

        if ($to === (int) $adminTask->assigned_to_user_id) {
            return back()->with('error', 'Not passed on: that task is already assigned to that person.');
        }

        $old = $adminTask->toArray();

        DB::transaction(function () use ($adminTask, $to, $data) {
            AdminTaskEvent::record($adminTask->id, 'passed_on', trim($data['reason']), $to);

            $adminTask->update(['assigned_to_user_id' => $to]);
        });

        Audit::log('admin_task_passed_on', AdminTask::class, (int) $adminTask->id, $old, $adminTask->fresh()->toArray(), $request);

        return back()->with('success', 'Task passed on to ' . ($adminTask->fresh()->assignee?->name ?? 'the admin') . '.');
    }

    /** Super Admin only (route middleware). Back to pending; completions stay on the log. */
    public function reopen(Request $request, AdminTask $adminTask)
    {
        if ($adminTask->isPending()) {
            return back()->with('error', 'That task is already pending.');
        }

        $old = $adminTask->toArray();

        DB::transaction(function () use ($adminTask) {
            $adminTask->update([
                'status'              => AdminTask::PENDING,
                'reopened_by_user_id' => auth()->id(),
                'reopened_at'         => now(),
            ]);

            AdminTaskEvent::record($adminTask->id, 'reopened');
        });

        Audit::log('admin_task_reopened', AdminTask::class, (int) $adminTask->id, $old, $adminTask->fresh()->toArray(), $request);

        return back()->with('success', 'Task reopened — it is pending again.');
    }

    /** Super Admin only (route middleware). */
    public function update(Request $request, AdminTask $adminTask)
    {
        $data = $request->validate([
            'body'                => 'required|string|max:2000',
            'assigned_to_user_id' => 'required|integer|exists:users,id',
        ]);

        if (!AdminTask::isAssignable((int) $data['assigned_to_user_id'])) {
            return back()->with('error', 'Not saved: a task can only be assigned to an Admin or Super Admin.');
        }

        $old = $adminTask->toArray();

        DB::transaction(function () use ($adminTask, $data) {
            $movedTo = (int) $data['assigned_to_user_id'] !== (int) $adminTask->assigned_to_user_id
                ? (int) $data['assigned_to_user_id']
                : null;

            $adminTask->update([
                'body'                => trim($data['body']),
                'assigned_to_user_id' => (int) $data['assigned_to_user_id'],
            ]);

            AdminTaskEvent::record($adminTask->id, 'edited', null, $movedTo);
        });

        Audit::log('admin_task_edited', AdminTask::class, (int) $adminTask->id, $old, $adminTask->fresh()->toArray(), $request);

        return back()->with('success', 'Task updated.');
    }

    /** Super Admin only (route middleware). The event log row survives. */
    public function destroy(Request $request, AdminTask $adminTask)
    {
        $old = $adminTask->toArray();
        $id  = (int) $adminTask->id;

        DB::transaction(function () use ($adminTask, $id) {
            AdminTaskEvent::record($id, 'deleted');
            $adminTask->delete();
        });

        Audit::log('admin_task_deleted', AdminTask::class, $id, $old, null, $request);

        return back()->with('success', 'Task deleted.');
    }
}
