@extends('layouts.default')

@section('content')
<style>
    /* V7 History page: page-local styles (no asset rebuild needed). */
    .h-row-danger { background: #fef2f2; }
    .h-row-warn   { background: #fffbeb; }
    .h-detail     { font-size: 12px; color: #4b5563; margin-top: 2px; }
    .h-detail-removed { color: #b91c1c; font-weight: 600; }
    .h-mono       { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11px; color: #6b7280; }
    .h-table td   { vertical-align: top; }
</style>

<div class="container mx-auto p-6">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="text-2xl font-bold">History — {{ $event->event_name }}</h2>
            <p class="text-sm text-gray-600">Every change to this event's assignments: who did it, when and from which network. Newest first. Red = something was removed, amber = guard swapped / count lowered / cancelled.</p>
        </div>
        <a href="{{ route('events.show', $event->id) }}"
           class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-100">
            Back to event
        </a>
    </div>

    <form method="GET" class="flex items-center gap-3 mb-4">
        <label class="text-sm font-medium">Shift date</label>
        <input type="date" name="date" value="{{ $filterDate }}" class="border rounded px-3 py-2 text-sm">
        <label class="text-sm font-medium">User</label>
        <select name="user" class="border rounded px-3 py-2 text-sm">
            <option value="">Everyone</option>
            @foreach($users as $u)
                <option value="{{ $u->id }}" @selected($filterUser === (int) $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Filter</button>
        @if($filterDate || $filterUser)
            <a href="{{ route('events.history', $event->id) }}" class="text-sm text-gray-600">Clear</a>
        @endif
    </form>

    <div class="bg-white border rounded-lg overflow-x-auto">
        <table class="min-w-full text-sm h-table">
            <thead class="bg-gray-100">
                <tr>
                    <th class="border-b px-3 py-2 text-left">When (UK)</th>
                    <th class="border-b px-3 py-2 text-left">Pakistan</th>
                    <th class="border-b px-3 py-2 text-left">User</th>
                    <th class="border-b px-3 py-2 text-left">What happened</th>
                    <th class="border-b px-3 py-2 text-left">Network (IP)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $e)
                    <tr class="{{ $e['kind'] === 'danger' ? 'h-row-danger' : ($e['kind'] === 'warn' ? 'h-row-warn' : '') }}">
                        <td class="border-b px-3 py-2 whitespace-nowrap">{{ $e['when_uk'] }}</td>
                        <td class="border-b px-3 py-2 whitespace-nowrap">{{ $e['when_pk'] }}</td>
                        <td class="border-b px-3 py-2 whitespace-nowrap font-semibold">{{ $e['user'] }}</td>
                        <td class="border-b px-3 py-2">
                            {{ $e['what'] }}
                            @foreach(array_slice($e['details'], 0, 60) as $line)
                                <div class="h-detail {{ str_starts_with($line, 'REMOVED') || str_contains($line, 'DAY REMOVED') ? 'h-detail-removed' : '' }}">{{ $line }}</div>
                            @endforeach
                            @if(count($e['details']) > 60)
                                <div class="h-detail">… and {{ count($e['details']) - 60 }} more</div>
                            @endif
                        </td>
                        <td class="border-b px-3 py-2"><span class="h-mono">{{ $e['ip'] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-4 text-gray-600">No changes recorded{{ $filterDate ? ' for that date' : '' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $entries->links() }}</div>
</div>
@endsection
