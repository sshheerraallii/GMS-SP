{{-- V6-P3: one event on the homepage: event -> guards -> shifts. No finance. --}}
<details class="gms-home border-b">
    <summary class="gms-row cursor-pointer items-center px-4 py-3 hover:bg-gray-50">
        <div class="flex flex-wrap items-center gap-2 {{ $nested ? 'font-medium' : 'font-semibold' }} text-gray-900">
            <span class="gms-caret text-gray-400">&#9656;</span>
            <span>{{ $ev['name'] }}</span>
            @unless($nested)
                <span class="text-xs font-normal text-gray-500">{{ $ev['client_name'] }}</span>
            @endunless
            <span class="text-xs font-normal text-gray-400">{{ count($ev['guards']) }} {{ \Illuminate\Support\Str::plural('guard', count($ev['guards'])) }}</span>
        </div>
        <div class="text-right tabular-nums text-gray-600">{{ $ev['shift_count'] }}</div>
        <div class="text-right font-semibold tabular-nums text-gray-900">{{ number_format($ev['hours'], 2) }}</div>
    </summary>

    <div class="gms-indent pb-2">
        @foreach($ev['guards'] as $g)
            <details class="gms-home border-t">
                <summary class="gms-row cursor-pointer items-center px-4 py-2 text-sm hover:bg-gray-50">
                    <div class="flex items-center gap-2 text-gray-800">
                        <span class="gms-caret text-gray-400">&#9656;</span>
                        <span>{{ $g['name'] }}</span>
                    </div>
                    <div class="text-right tabular-nums text-gray-500">{{ $g['shift_count'] }}</div>
                    <div class="text-right tabular-nums text-gray-800">{{ number_format($g['hours'], 2) }}</div>
                </summary>

                <div class="gms-indent-2 overflow-x-auto pb-2">
                    <table class="min-w-full text-xs">
                        <thead class="text-gray-500">
                            <tr>
                                <th class="gms-cell text-left font-medium">Date</th>
                                <th class="gms-cell text-left font-medium">Start</th>
                                <th class="gms-cell text-left font-medium">End</th>
                                <th class="gms-cell text-left font-medium">Break</th>
                                <th class="gms-cell text-left font-medium">Site</th>
                                <th class="gms-cell text-right font-medium">Hours</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            @foreach($g['shifts'] as $s)
                                <tr>
                                    <td class="gms-cell whitespace-nowrap">{{ \Carbon\Carbon::parse($s['date'])->format('D d M') }}</td>
                                    <td class="gms-cell tabular-nums">{{ $s['start'] }}</td>
                                    <td class="gms-cell tabular-nums">{{ $s['end'] }}</td>
                                    <td class="gms-cell tabular-nums">{{ rtrim(rtrim(number_format($s['break'], 2), '0'), '.') }}h</td>
                                    <td class="gms-cell">{{ $s['location'] ?: '—' }}</td>
                                    <td class="gms-cell text-right tabular-nums">{{ number_format($s['hours'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endforeach
    </div>
</details>
