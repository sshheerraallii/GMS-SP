{{--
  V8-P3: one handoff. Shared by the homepage block and the Super Admin
  history page, so both read identically.

  Expects: $handoff, $entries (crediting shift_booking_logs rows in the
  handoff's window), $isSuper.
--}}
<div class="border-b px-4 py-3">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <div class="text-sm font-semibold text-gray-900">{{ $handoff->who() }}</div>
            <div class="text-xs text-gray-500">
                {{ \Carbon\Carbon::parse($handoff->created_at)->timezone('Europe/London')->format('D j M Y, H:i') }} UK
                @if($handoff->window_from)
                    · covers from {{ \Carbon\Carbon::parse($handoff->window_from)->timezone('Europe/London')->format('D j M, H:i') }}
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="text-right text-xs text-gray-500">
                <span class="font-semibold tabular-nums text-gray-900">{{ $handoff->shifts_booked }}</span>
                {{ \Illuminate\Support\Str::plural('shift', (int) $handoff->shifts_booked) }} ·
                <span class="font-semibold tabular-nums text-gray-900">{{ number_format((float) $handoff->hours_booked, 2) }}</span> h
            </div>

            @if($isSuper)
                <form method="POST" action="{{ route('handoffs.destroy', $handoff) }}"
                      onsubmit="return confirm('Delete this handoff permanently?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="rounded-lg border border-red-300 px-3 py-1 text-xs font-medium text-red-700 hover:bg-gray-50">
                        Delete
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="mt-2 whitespace-pre-line text-sm text-gray-900">{{ $handoff->body }}</div>

    @if($entries->count())
        <details class="gms-home mt-2">
            <summary class="cursor-pointer select-none text-xs font-medium text-gray-700 hover:underline">
                Shifts booked in this period ({{ $entries->count() }})
            </summary>
            <div class="mt-2 overflow-x-auto">
                <table class="min-w-full text-xs">
                    <thead>
                        <tr class="bg-gray-50 text-left text-gray-500">
                            <th class="px-3 py-2 font-semibold">Date</th>
                            <th class="px-3 py-2 font-semibold">Event</th>
                            <th class="px-3 py-2 font-semibold">Guard</th>
                            <th class="px-3 py-2 font-semibold">Times</th>
                            <th class="px-3 py-2 text-right font-semibold">Hours</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($entries as $entry)
                            <tr class="border-b">
                                <td class="px-3 py-2 text-gray-700">{{ \Carbon\Carbon::parse($entry->date)->format('D j M') }}</td>
                                <td class="px-3 py-2 text-gray-700">{{ $entry->event_name ?: ('Event #' . $entry->event_id) }}</td>
                                <td class="px-3 py-2 text-gray-700">
                                    {{ $entry->who() }}
                                    @if($entry->action === 'guard_swapped')
                                        <span class="text-gray-400">(swap)</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 tabular-nums text-gray-700">
                                    {{ substr((string) $entry->start_time, 0, 5) }}–{{ substr((string) $entry->end_time, 0, 5) }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums text-gray-700">{{ number_format((float) $entry->hours, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</div>
