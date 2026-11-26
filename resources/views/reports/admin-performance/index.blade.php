@extends('layouts.default')

@section('title', "Admin Staff's Performance Report")

@section('content')
{{-- V8-P4: every admin side by side for one Monday–Sunday week. Super Admin only. --}}
<div class="max-w-7xl mx-auto mt-6 space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Admin Staff's Performance Report</h1>
            <p class="text-sm text-gray-500">
                Week {{ $week['label'] }} (Monday to Sunday, UK time).
                Hours are counted in the week the booking was made, not the week the shift falls in.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reports.adminPerformance.index', ['week' => $week['prev']]) }}"
               class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                &larr; Previous
            </a>
            @unless($week['is_current'])
                <a href="{{ route('reports.adminPerformance.index') }}"
                   class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    This week
                </a>
                <a href="{{ route('reports.adminPerformance.index', ['week' => $week['next']]) }}"
                   class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Next &rarr;
                </a>
            @endunless
            <a href="{{ route('reports.adminPerformance.excel', ['week' => $week['from']->toDateString()]) }}"
               class="rounded-lg bg-gray-900 px-3 py-2 text-sm font-medium text-white hover:bg-gray-800">
                Excel
            </a>
            <a href="{{ route('reports.adminPerformance.pdf', ['week' => $week['from']->toDateString()]) }}"
               class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                PDF
            </a>
        </div>
    </div>

    {{-- Totals --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
        @foreach([
            ['Hours booked', number_format($totals['hours_booked'], 2)],
            ['Shifts booked', number_format($totals['shifts_booked'])],
            ['Handoffs', number_format($totals['handoffs'])],
            ['Tasks completed', number_format($totals['tasks_done'])],
            ['Tasks handed over', number_format($totals['tasks_passed'])],
            ['Admins', number_format($totals['admins'])],
        ] as [$label, $value])
            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <div class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $label }}</div>
                <div class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    {{-- Per admin --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-4 py-2">Admin</th>
                        <th class="px-4 py-2 text-right">Hours booked</th>
                        <th class="px-4 py-2 text-right">Shifts</th>
                        <th class="px-4 py-2 text-right">Tasks done</th>
                        <th class="px-4 py-2 text-right">Handed over</th>
                        <th class="px-4 py-2 text-right">Received</th>
                        <th class="px-4 py-2 text-right">Handoffs</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900">{{ $row['name'] }}</div>
                                <div class="text-xs text-gray-500">
                                    {{ $row['roles'] }}@unless($row['exists']) · account removed @endunless
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-900">{{ number_format($row['hours_booked'], 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-700">{{ $row['shifts_booked'] }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-700">{{ $row['tasks_done'] }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-700">{{ $row['tasks_passed'] }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-700">{{ $row['tasks_received'] }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-700">{{ $row['handoffs'] }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('reports.adminPerformance.index', ['week' => $week['from']->toDateString(), 'user' => $row['user_id']]) }}"
                                   class="text-xs font-medium text-gray-700 hover:underline">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-6 text-center text-sm text-gray-500">
                                Nothing recorded for this week.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Drill-down --}}
    @if($open)
        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xl font-semibold text-gray-900">{{ $open['name'] }} — week detail</h2>
                <a href="{{ route('reports.adminPerformance.index', ['week' => $week['from']->toDateString()]) }}"
                   class="rounded-lg border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                    Close
                </a>
            </div>

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
                <div class="border-b bg-gray-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Shifts booked ({{ $open['bookings']->count() }})
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <thead>
                            <tr class="border-b bg-gray-50 text-left text-gray-500">
                                <th class="px-3 py-2 font-semibold">Booked at (UK)</th>
                                <th class="px-3 py-2 font-semibold">Shift date</th>
                                <th class="px-3 py-2 font-semibold">Event</th>
                                <th class="px-3 py-2 font-semibold">Guard</th>
                                <th class="px-3 py-2 font-semibold">Times</th>
                                <th class="px-3 py-2 text-right font-semibold">Hours</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($open['bookings'] as $b)
                                <tr class="border-b">
                                    <td class="px-3 py-2 text-gray-500">{{ \Carbon\Carbon::parse($b->created_at)->timezone('Europe/London')->format('D j M, H:i') }}</td>
                                    <td class="px-3 py-2 text-gray-700">{{ \Carbon\Carbon::parse($b->date)->format('D j M') }}</td>
                                    <td class="px-3 py-2 text-gray-700">{{ $b->event_name ?: ('Event #' . $b->event_id) }}</td>
                                    <td class="px-3 py-2 text-gray-700">
                                        {{ $b->who() }}
                                        @if($b->action === 'guard_swapped')
                                            <span class="text-gray-400">(swap)</span>
                                        @endif
                                        {{-- V10-P1: one admin booking for another. Super Admin only;
                                             this whole page is already Super Admin. --}}
                                        @if($b->enteredOnBehalf())
                                            <details class="inline">
                                                <summary class="cursor-pointer select-none text-[11px] text-gray-500">on behalf</summary>
                                                <span class="text-[11px] text-gray-500">entered by {{ $b->user_name ?: ('user #' . $b->user_id) }}</span>
                                            </details>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 tabular-nums text-gray-700">{{ substr((string) $b->start_time, 0, 5) }}–{{ substr((string) $b->end_time, 0, 5) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums text-gray-700">{{ number_format((float) $b->hours, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">No shifts booked this week.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @foreach([
                ['Tasks completed', $open['done'], 'note'],
                ['Tasks handed over', $open['passed'], 'to'],
                ['Tasks received', $open['received'], 'from'],
            ] as [$label, $items, $mode])
                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
                    <div class="border-b bg-gray-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                        {{ $label }} ({{ $items->count() }})
                    </div>
                    @forelse($items as $item)
                        <div class="border-b px-4 py-3">
                            <div class="text-xs text-gray-500">
                                {{ \Carbon\Carbon::parse($item->created_at)->timezone('Europe/London')->format('D j M, H:i') }}
                                @if($mode === 'to' && $item->toUser)
                                    · to {{ $item->toUser->name }}
                                @elseif($mode === 'from' && $item->user)
                                    · from {{ $item->user->name }}
                                @endif
                            </div>
                            <div class="mt-1 whitespace-pre-line text-sm text-gray-900">{{ $item->task?->body ?? 'Task deleted' }}</div>
                            @if($item->note)
                                <div class="mt-1 whitespace-pre-line rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-700">{{ $item->note }}</div>
                            @endif
                        </div>
                    @empty
                        <div class="px-4 py-4 text-center text-sm text-gray-500">None this week.</div>
                    @endforelse
                </div>
            @endforeach

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
                <div class="border-b bg-gray-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Handoffs submitted ({{ $open['handoffs']->count() }})
                </div>
                @forelse($open['handoffs'] as $handoff)
                    @include('partials.admin-handoff-row', ['handoff' => $handoff, 'entries' => collect(), 'isSuper' => false])
                @empty
                    <div class="px-4 py-4 text-center text-sm text-gray-500">None this week.</div>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection
