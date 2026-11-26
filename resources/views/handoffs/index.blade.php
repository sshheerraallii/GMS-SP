@extends('layouts.default')

@section('title', 'Handoffs')

@section('content')
{{-- V8-P3: full handoff history. Super Admin only (route middleware). --}}
@php
    $entriesByHandoff = \App\Models\AdminHandoff::entriesFor($handoffs->getCollection());
@endphp

<div class="max-w-7xl mx-auto mt-6 space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-gray-900">Shift handoffs</h1>
        <p class="text-sm text-gray-500">
            Every handoff submitted, newest first. Times are UK.
            The shifts attached to each one are the shifts that admin booked in the period it covers.
        </p>
    </div>

    <form method="GET" action="{{ route('handoffs.index') }}"
          class="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4">
        <div>
            <label class="block text-xs font-medium uppercase tracking-wide text-gray-500">Admin</label>
            <select name="user" class="mt-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <option value="">All</option>
                @foreach($admins as $admin)
                    <option value="{{ $admin->id }}" @selected((int) $filterUser === (int) $admin->id)>{{ $admin->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium uppercase tracking-wide text-gray-500">From</label>
            <input type="date" name="from" value="{{ $filterFrom }}"
                   class="mt-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-xs font-medium uppercase tracking-wide text-gray-500">To</label>
            <input type="date" name="to" value="{{ $filterTo }}"
                   class="mt-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>

        <button type="submit"
                class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
            Filter
        </button>

        @if($filterUser || $filterFrom || $filterTo)
            <a href="{{ route('handoffs.index') }}"
               class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Clear
            </a>
        @endif
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="border-b bg-gray-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
            {{ $handoffs->total() }} {{ \Illuminate\Support\Str::plural('handoff', $handoffs->total()) }}
        </div>

        @forelse($handoffs as $handoff)
            @include('partials.admin-handoff-row', [
                'handoff' => $handoff,
                'entries' => $entriesByHandoff[$handoff->id] ?? collect(),
                'isSuper' => true,
            ])
        @empty
            <div class="px-4 py-6 text-center text-sm text-gray-500">
                No handoffs match that filter.
            </div>
        @endforelse
    </div>

    <div>
        {{ $handoffs->links() }}
    </div>
</div>
@endsection
