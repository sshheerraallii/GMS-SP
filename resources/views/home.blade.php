@extends('layouts.default')

@section('title', 'Home')

@section('content')
<div class="max-w-7xl mx-auto mt-6 space-y-6">
    {{-- V8: admin desk (Admin + Super Admin only) --}}
    @if($showAdminDesk)
        @include('partials.admin-performance-mine')
        @include('partials.admin-tasks')
        @include('partials.admin-handoffs')
    @endif
</div>

{{-- V6-P3: company-wide hours assigned to guards, 1st of this month to today. No finance. --}}
<div class="max-w-7xl mx-auto mt-6 space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Hours this month</h1>
            <p class="text-sm text-gray-500">
                Company-wide hours assigned to guards,
                {{ \Carbon\Carbon::parse($from)->format('d M Y') }} to {{ \Carbon\Carbon::parse($to)->format('d M Y') }} (today).
                Cancelled shifts are not counted; breaks are subtracted.
            </p>
        </div>

        <div class="inline-flex overflow-hidden rounded-lg border border-gray-300 bg-white text-sm">
            <a href="{{ route('home', ['group' => 'event']) }}"
               class="border-r border-gray-300 px-4 py-2 font-medium {{ $group === 'event' ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-50' }}">Event-wise</a>
            <a href="{{ route('home', ['group' => 'client']) }}"
               class="px-4 py-2 font-medium {{ $group === 'client' ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-50' }}">Client-wise</a>
        </div>
    </div>

    {{-- Totals --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach([
            ['Total hours', number_format($totals['hours'], 2)],
            ['Shifts', number_format($totals['shifts'])],
            ['Guards', number_format($totals['guards'])],
            ['Events', number_format($totals['events'])],
        ] as [$label, $value])
            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <div class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $label }}</div>
                <div class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="gms-row border-b bg-gray-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
            <div>{{ $group === 'client' ? 'Client' : 'Event' }}</div>
            <div class="text-right">Shifts</div>
            <div class="text-right">Hours</div>
        </div>

        @if($group === 'client')
            @forelse($clients as $client)
                <details class="gms-home border-b">
                    <summary class="gms-row cursor-pointer items-center px-4 py-3 hover:bg-gray-50">
                        <div class="flex flex-wrap items-center gap-2 font-semibold text-gray-900">
                            <span class="gms-caret text-gray-400">&#9656;</span>
                            @if($client['color'])
                                <span class="inline-block h-3 w-3 rounded-full" style="background-color: {{ $client['color'] }}"></span>
                            @endif
                            <span>{{ $client['name'] }}</span>
                            <span class="text-xs font-normal text-gray-400">{{ count($client['events']) }} {{ \Illuminate\Support\Str::plural('event', count($client['events'])) }} · {{ $client['guard_count'] }} {{ \Illuminate\Support\Str::plural('guard', $client['guard_count']) }}</span>
                        </div>
                        <div class="text-right tabular-nums text-gray-600">{{ $client['shift_count'] }}</div>
                        <div class="text-right font-semibold tabular-nums text-gray-900">{{ number_format($client['hours'], 2) }}</div>
                    </summary>
                    <div class="gms-indent bg-gray-50">
                        @foreach($client['events'] as $ev)
                            @include('partials.home-event', ['ev' => $ev, 'nested' => true])
                        @endforeach
                    </div>
                </details>
            @empty
                <div class="px-4 py-10 text-center text-sm text-gray-500">No hours assigned yet this month.</div>
            @endforelse
        @else
            @forelse($events as $ev)
                @include('partials.home-event', ['ev' => $ev, 'nested' => false])
            @empty
                <div class="px-4 py-10 text-center text-sm text-gray-500">No hours assigned yet this month.</div>
            @endforelse
        @endif

        @if($totals['events'] > 0)
            <div class="gms-row border-t bg-gray-50 px-4 py-3 text-sm font-semibold text-gray-900">
                <div>Total</div>
                <div class="text-right tabular-nums">{{ number_format($totals['shifts']) }}</div>
                <div class="text-right tabular-nums">{{ number_format($totals['hours'], 2) }}</div>
            </div>
        @endif
    </div>
</div>

{{-- Expand/collapse arrows without needing new compiled Tailwind classes. --}}
<style>
    .gms-row { display: grid; grid-template-columns: minmax(0, 7fr) minmax(0, 2fr) minmax(0, 3fr); }
    .gms-indent { padding-left: 1.5rem; }
    .gms-indent-2 { padding-left: 2.25rem; }
    .gms-cell { padding: .25rem 1rem .25rem 0; }
    details.gms-home > summary { list-style: none; }
    details.gms-home > summary::-webkit-details-marker { display: none; }
    details.gms-home > summary .gms-caret { display: inline-block; width: .75rem; transition: transform .15s; }
    details.gms-home[open] > summary .gms-caret { transform: rotate(90deg); }
</style>
@endsection
