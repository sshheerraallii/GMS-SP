{{--
  V8-P4: the admin's own week. Same numbers as the Super Admin report,
  this person's row only, with a week picker.
--}}
<div class="space-y-3">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-xl font-semibold text-gray-900">My week</h2>
            <p class="text-sm text-gray-500">
                {{ $myWeek['label'] }} — Monday to Sunday, UK time.
                Hours count in the week you made the booking.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('home', ['group' => $group, 'week' => $myWeek['prev']]) }}"
               class="rounded-lg border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                &larr; Previous
            </a>
            @unless($myWeek['is_current'])
                <a href="{{ route('home', ['group' => $group]) }}"
                   class="rounded-lg border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                    This week
                </a>
                <a href="{{ route('home', ['group' => $group, 'week' => $myWeek['next']]) }}"
                   class="rounded-lg border border-gray-300 px-3 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                    Next &rarr;
                </a>
            @endunless
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
        @foreach([
            ['Hours booked', number_format($myWeekRow['hours_booked'], 2)],
            ['Shifts booked', number_format($myWeekRow['shifts_booked'])],
            ['Handoffs submitted', number_format($myWeekRow['handoffs'])],
            ['Tasks completed', number_format($myWeekRow['tasks_done'])],
            ['Tasks handed over', number_format($myWeekRow['tasks_passed'])],
            ['Tasks received', number_format($myWeekRow['tasks_received'])],
        ] as [$label, $value])
            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <div class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $label }}</div>
                <div class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    @if($myWeekBookings->count())
        <details class="gms-home overflow-hidden rounded-xl border border-gray-200 bg-white">
            <summary class="cursor-pointer select-none border-b bg-gray-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                The shifts I booked this week ({{ $myWeekBookings->count() }})
            </summary>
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
                        @foreach($myWeekBookings as $b)
                            <tr class="border-b">
                                <td class="px-3 py-2 text-gray-500">{{ \Carbon\Carbon::parse($b->created_at)->timezone('Europe/London')->format('D j M, H:i') }}</td>
                                <td class="px-3 py-2 text-gray-700">{{ \Carbon\Carbon::parse($b->date)->format('D j M') }}</td>
                                <td class="px-3 py-2 text-gray-700">{{ $b->event_name ?: ('Event #' . $b->event_id) }}</td>
                                <td class="px-3 py-2 text-gray-700">
                                    {{ $b->who() }}
                                    @if($b->action === 'guard_swapped')
                                        <span class="text-gray-400">(swap)</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 tabular-nums text-gray-700">{{ substr((string) $b->start_time, 0, 5) }}–{{ substr((string) $b->end_time, 0, 5) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums text-gray-700">{{ number_format((float) $b->hours, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</div>
