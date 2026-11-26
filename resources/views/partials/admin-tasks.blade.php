{{--
  V8-P2: pending admin tasks on the homepage.

  Every task always has an admin on it. A pending task blocks its holder
  from submitting a shift handoff, so "Pass on" is the way out when they
  cannot finish it before they leave.

  Shown to Admin + Super Admin only (gate manage-admin-tasks).
  Super Admin additionally gets: filter by admin, completed view,
  reopen / edit / delete.
--}}
@php
    $isSuper = auth()->user()->hasRole('Super Admin');
@endphp

<div class="space-y-3">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-xl font-semibold text-gray-900">Pending tasks</h2>
            <p class="text-sm text-gray-500">
                Work that has to carry on after your shift. Every task is held by one admin.
                You cannot submit a handoff while you are still holding one.
            </p>
        </div>

        <details class="gms-home">
            <summary class="cursor-pointer select-none rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                New task
            </summary>
            <form method="POST" action="{{ route('admin-tasks.store') }}"
                  class="mt-3 w-full rounded-xl border border-gray-200 bg-white p-4 md:w-80">
                @csrf
                <label class="block text-xs font-medium uppercase tracking-wide text-gray-500">Task</label>
                <textarea name="body" rows="3" required maxlength="2000"
                          class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"
                          placeholder="What needs doing"></textarea>

                <label class="mt-3 block text-xs font-medium uppercase tracking-wide text-gray-500">Assign to</label>
                <select name="assigned_to_user_id" required
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    @foreach($assignableAdmins as $admin)
                        <option value="{{ $admin->id }}" @selected((int) $admin->id === (int) auth()->id())>{{ $admin->name }}</option>
                    @endforeach
                </select>

                <button type="submit"
                        class="mt-3 w-full rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                    Create task
                </button>
            </form>
        </details>
    </div>

    {{-- ---------------------------------------------------------------- --}}
    {{-- Mine                                                             --}}
    {{-- ---------------------------------------------------------------- --}}
    <div class="overflow-hidden rounded-xl border {{ $myTasks->count() ? 'border-amber-300' : 'border-gray-200' }} bg-white">
        <div class="border-b {{ $myTasks->count() ? 'bg-amber-50' : 'bg-gray-50' }} px-4 py-2 text-xs font-semibold uppercase tracking-wide {{ $myTasks->count() ? 'text-amber-800' : 'text-gray-500' }}">
            Mine — {{ $myTasks->count() }} {{ \Illuminate\Support\Str::plural('task', $myTasks->count()) }}
            @if($myTasks->count())
                · handoff blocked until these are cleared
            @endif
        </div>

        @forelse($myTasks as $task)
            <div class="border-b px-4 py-3">
                <div class="whitespace-pre-line text-sm text-gray-900">{{ $task->body }}</div>
                <div class="mt-1 text-xs text-gray-500">
                    From {{ $task->creator?->name ?? 'unknown' }} ·
                    {{ \Carbon\Carbon::parse($task->created_at)->timezone('Europe/London')->format('D j M, H:i') }}
                    @if($task->reopened_at)
                        · reopened {{ \Carbon\Carbon::parse($task->reopened_at)->timezone('Europe/London')->format('j M, H:i') }}
                    @endif
                </div>

                <div class="mt-2 flex flex-wrap gap-2">
                    {{-- Complete: note required --}}
                    <details class="gms-home">
                        <summary class="cursor-pointer select-none rounded-lg border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                            Complete
                        </summary>
                        <form method="POST" action="{{ route('admin-tasks.complete', $task) }}" class="mt-2">
                            @csrf
                            <textarea name="completion_note" rows="2" required maxlength="2000"
                                      class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm md:w-80"
                                      placeholder="What was done (required)"></textarea>
                            <button type="submit"
                                    class="mt-2 rounded-lg bg-gray-900 px-3 py-1 text-xs font-medium text-white hover:bg-gray-800">
                                Mark complete
                            </button>
                        </form>
                    </details>

                    {{-- Pass on: target + reason required --}}
                    <details class="gms-home">
                        <summary class="cursor-pointer select-none rounded-lg border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                            Pass on
                        </summary>
                        <form method="POST" action="{{ route('admin-tasks.passOn', $task) }}" class="mt-2">
                            @csrf
                            <select name="to_user_id" required
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm md:w-80">
                                @foreach($assignableAdmins as $admin)
                                    @if((int) $admin->id !== (int) $task->assigned_to_user_id)
                                        <option value="{{ $admin->id }}">{{ $admin->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <textarea name="reason" rows="2" required maxlength="2000"
                                      class="mt-2 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm md:w-80"
                                      placeholder="Why it is being passed on (required)"></textarea>
                            <button type="submit"
                                    class="mt-2 rounded-lg bg-gray-900 px-3 py-1 text-xs font-medium text-white hover:bg-gray-800">
                                Pass on
                            </button>
                        </form>
                    </details>
                </div>
            </div>
        @empty
            <div class="px-4 py-6 text-center text-sm text-gray-500">
                Nothing on you. You are clear to hand off.
            </div>
        @endforelse
    </div>

    {{-- ---------------------------------------------------------------- --}}
    {{-- Everyone                                                         --}}
    {{-- ---------------------------------------------------------------- --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="flex flex-col gap-2 border-b bg-gray-50 px-4 py-2 md:flex-row md:items-center md:justify-between">
            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                {{ $showCompletedTasks ? 'Completed tasks' : 'All pending tasks' }} — {{ $allTasks->count() }}
            </div>

            @if($isSuper)
                <form method="GET" action="{{ route('home') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="group" value="{{ $group }}">
                    <select name="tasks_user" class="rounded-lg border border-gray-300 px-2 py-1 text-xs">
                        <option value="">All admins</option>
                        @foreach($assignableAdmins as $admin)
                            <option value="{{ $admin->id }}" @selected((int) $taskFilterUser === (int) $admin->id)>{{ $admin->name }}</option>
                        @endforeach
                    </select>
                    <select name="tasks_completed" class="rounded-lg border border-gray-300 px-2 py-1 text-xs">
                        <option value="0" @selected(!$showCompletedTasks)>Pending</option>
                        <option value="1" @selected($showCompletedTasks)>Completed</option>
                    </select>
                    <button type="submit"
                            class="rounded-lg border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                        Apply
                    </button>
                </form>
            @endif
        </div>

        <div class="overflow-x-auto">
            @forelse($allTasks as $task)
                <div class="border-b px-4 py-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="whitespace-pre-line text-sm text-gray-900">{{ $task->body }}</div>
                            <div class="mt-1 text-xs text-gray-500">
                                Held by <span class="font-medium text-gray-700">{{ $task->assignee?->name ?? ('User #' . $task->assigned_to_user_id) }}</span>
                                · created by {{ $task->creator?->name ?? 'unknown' }}
                                {{ \Carbon\Carbon::parse($task->created_at)->timezone('Europe/London')->format('j M, H:i') }}
                                @if($task->status === \App\Models\AdminTask::COMPLETED)
                                    · completed by {{ $task->completer?->name ?? 'unknown' }}
                                    {{ \Carbon\Carbon::parse($task->completed_at)->timezone('Europe/London')->format('j M, H:i') }}
                                @endif
                            </div>
                            @if($task->status === \App\Models\AdminTask::COMPLETED && $task->completion_note)
                                <div class="mt-1 whitespace-pre-line rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-700">
                                    {{ $task->completion_note }}
                                </div>
                            @endif
                        </div>

                        @if($isSuper)
                            <div class="flex flex-wrap gap-2">
                                @if($task->status === \App\Models\AdminTask::COMPLETED)
                                    <form method="POST" action="{{ route('admin-tasks.reopen', $task) }}">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-lg border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                            Reopen
                                        </button>
                                    </form>
                                @endif

                                <details class="gms-home">
                                    <summary class="cursor-pointer select-none rounded-lg border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                        Edit
                                    </summary>
                                    <form method="POST" action="{{ route('admin-tasks.update', $task) }}" class="mt-2">
                                        @csrf
                                        @method('PUT')
                                        <textarea name="body" rows="2" required maxlength="2000"
                                                  class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm md:w-80">{{ $task->body }}</textarea>
                                        <select name="assigned_to_user_id" required
                                                class="mt-2 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm md:w-80">
                                            @foreach($assignableAdmins as $admin)
                                                <option value="{{ $admin->id }}" @selected((int) $admin->id === (int) $task->assigned_to_user_id)>{{ $admin->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit"
                                                class="mt-2 rounded-lg bg-gray-900 px-3 py-1 text-xs font-medium text-white hover:bg-gray-800">
                                            Save
                                        </button>
                                    </form>
                                </details>

                                <form method="POST" action="{{ route('admin-tasks.destroy', $task) }}"
                                      onsubmit="return confirm('Delete this task permanently? The activity log keeps a record.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="rounded-lg border border-red-300 px-3 py-1 text-xs font-medium text-red-700 hover:bg-gray-50">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-4 py-6 text-center text-sm text-gray-500">
                    {{ $showCompletedTasks ? 'No completed tasks.' : 'No pending tasks anywhere. Everything is clear.' }}
                </div>
            @endforelse
        </div>
    </div>
</div>
