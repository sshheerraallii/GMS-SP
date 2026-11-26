{{--
  V8-P3: shift handoffs on the homepage.

  The admin going off shift writes what the next shift needs to know. The
  shifts they booked since their own last handoff are attached automatically.
  Submitting is blocked while they still hold a pending task.

  The list below shows the last 24h of everyone's handoffs, newest first.
--}}
@php
    $isSuper = auth()->user()->hasRole('Super Admin');
    $entriesByHandoff = \App\Models\AdminHandoff::entriesFor($recentHandoffs);
    $ukTime = fn ($t) => \Carbon\Carbon::parse($t)->timezone('Europe/London');
@endphp

<div class="space-y-3">
    <div>
        <h2 class="text-xl font-semibold text-gray-900">Shift handoffs</h2>
        <p class="text-sm text-gray-500">
            What the shift covering after you needs to know. Last 24 hours, newest first.
        </p>
    </div>

    {{-- ---------------------------------------------------------------- --}}
    {{-- Write one                                                        --}}
    {{-- ---------------------------------------------------------------- --}}
    @if($handoffBlocked > 0)
        <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3">
            <div class="text-sm font-semibold text-amber-800">
                You cannot hand off yet
            </div>
            <div class="mt-1 text-sm text-amber-700">
                You are still holding {{ $handoffBlocked }}
                {{ \Illuminate\Support\Str::plural('pending task', $handoffBlocked) }}.
                Complete it, or pass it on to another admin, and the handoff box will open.
            </div>
        </div>
    @else
        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <form method="POST" action="{{ route('handoffs.store') }}"
                  onsubmit="return confirm('Submit this handoff? It cannot be edited afterwards.');">
                @csrf
                <label class="block text-xs font-medium uppercase tracking-wide text-gray-500">Your handoff</label>
                <textarea name="body" rows="4" required maxlength="5000"
                          class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"
                          placeholder="Anything the next shift has to pick up, watch out for, or chase."></textarea>

                @if($handoffPreview)
                    <div class="mt-2 text-xs text-gray-500">
                        Attached automatically:
                        <span class="font-medium text-gray-700">{{ $handoffPreview['shifts'] }}</span>
                        {{ \Illuminate\Support\Str::plural('shift', $handoffPreview['shifts']) }} booked ·
                        <span class="font-medium text-gray-700">{{ number_format($handoffPreview['hours'], 2) }}</span> hours,
                        @if($handoffPreview['first'])
                            covering the last 24 hours (your first handoff).
                        @else
                            since your last handoff on
                            {{ $ukTime($handoffPreview['from'])->format('D j M, H:i') }}.
                        @endif
                    </div>
                @endif

                <button type="submit"
                        class="mt-3 rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                    Submit handoff
                </button>
            </form>
        </div>
    @endif

    {{-- ---------------------------------------------------------------- --}}
    {{-- Last 24h                                                         --}}
    {{-- ---------------------------------------------------------------- --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="border-b bg-gray-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
            Last 24 hours — {{ $recentHandoffs->count() }}
            {{ \Illuminate\Support\Str::plural('handoff', $recentHandoffs->count()) }}
            @role('Super Admin')
                · <a href="{{ route('handoffs.index') }}" class="text-gray-700 hover:underline">full history</a>
            @endrole
        </div>

        @forelse($recentHandoffs as $handoff)
            @include('partials.admin-handoff-row', [
                'handoff' => $handoff,
                'entries' => $entriesByHandoff[$handoff->id] ?? collect(),
                'isSuper' => $isSuper,
            ])
        @empty
            <div class="px-4 py-6 text-center text-sm text-gray-500">
                No handoffs in the last 24 hours.
            </div>
        @endforelse
    </div>
</div>
