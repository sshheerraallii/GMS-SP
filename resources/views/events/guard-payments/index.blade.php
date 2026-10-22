@extends('layouts.default')

@section('title', 'Guard Pay & Payments')

@section('content')
<div class="max-w-7xl mx-auto mt-6 space-y-4">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Guard Pay &amp; Payments</h1>
            <p class="text-sm text-gray-500">{{ $event->event_name }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('events.guardPayments.export', $event->id) }}"
               class="rounded bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                Download Excel
            </a>
            <a href="{{ route('events.show', $event->id) }}"
               class="rounded border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Back to Event
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- V6-P4: per-event bulk "mark all unpaid paid". Already-paid guards are left alone. --}}
    @php $unpaidCount = $rows->filter(fn ($r) => ($r['paid_on'] ?? '') === '')->count(); @endphp
    @if($canEdit && $rows->isNotEmpty())
        <form method="POST" action="{{ route('events.guardPayments.markAllPaid', $event->id) }}"
              class="rounded-xl border border-gray-200 bg-white p-4"
              onsubmit="var d=this.querySelector('[name=paid_on]').value; if(!d){alert('Pick the Paid On date.'); return false;} return confirm('Mark {{ $unpaidCount }} unpaid {{ \Illuminate\Support\Str::plural('guard', $unpaidCount) }} paid on ' + d + '?\n\nEach guard\'s invoice for this event will be marked paid. Guards already paid are not changed.');">
            @csrf
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div class="text-sm font-semibold text-gray-900">Mark all unpaid as paid</div>
                <div class="text-xs text-gray-500">{{ $unpaidCount }} of {{ $rows->count() }} {{ \Illuminate\Support\Str::plural('guard', $rows->count()) }} unpaid</div>
            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                <div>
                    <label class="mb-1 block text-xs text-gray-600">Paid On *</label>
                    <input type="date" name="paid_on" data-autofill-today required class="w-full rounded border border-gray-300 px-2 py-1">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-gray-600">Paid By</label>
                    <input type="text" name="paid_by" maxlength="255" class="w-full rounded border border-gray-300 px-2 py-1">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-gray-600">Paid From Account</label>
                    <input type="text" name="paid_from_account" maxlength="255" class="w-full rounded border border-gray-300 px-2 py-1">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-gray-600">Remarks</label>
                    <input type="text" name="remarks" class="w-full rounded border border-gray-300 px-2 py-1">
                </div>
                <div class="flex items-end">
                    <button type="submit" {{ $unpaidCount === 0 ? 'disabled' : '' }}
                            class="w-full rounded bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-black disabled:opacity-50">
                        Mark {{ $unpaidCount }} paid
                    </button>
                </div>
            </div>
            <p class="mt-2 text-xs text-amber-700">Saving marks each unpaid guard's invoice for this event as paid. Blank fields keep what each guard's row already has.</p>
        </form>
    @endif

    <form method="POST" action="{{ route('events.guardPayments.save', $event->id) }}">
        @csrf

        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold">Guard Name</th>
                        <th class="px-3 py-2 text-right font-semibold">Total Hours</th>
                        <th class="px-3 py-2 text-right font-semibold">Pay Rate</th>
                        <th class="px-3 py-2 text-right font-semibold">Amount</th>
                        @if($canEdit)
                            <th class="px-3 py-2 text-right font-semibold">Expense</th>
                            <th class="px-3 py-2 text-right font-semibold">Total Payable</th>
                        @endif
                        <th class="px-3 py-2 text-left font-semibold">Sort Code</th>
                        <th class="px-3 py-2 text-left font-semibold">Account Number</th>
                        <th class="px-3 py-2 text-left font-semibold">Beneficiary Name</th>
                        <th class="px-3 py-2 text-left font-semibold">Paid By</th>
                        <th class="px-3 py-2 text-left font-semibold">Paid From Account</th>
                        <th class="px-3 py-2 text-left font-semibold">Paid On</th>
                        <th class="px-3 py-2 text-left font-semibold">Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rows as $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-2 font-medium text-gray-900">
                                {{ $row['guard_name'] }}
                                @if($row['category'])
                                    <span class="ml-1 text-[10px] uppercase text-gray-400">{{ $row['category'] }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format($row['total_hours'], 2) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format($row['pay_rate'], 2) }}@if($row['rate_varies'] ?? false) <span class="text-[10px] text-gray-400">avg</span>@endif</td>
                            <td class="px-3 py-2 text-right tabular-nums font-semibold">{{ number_format($row['amount'], 2) }}</td>
                            @if($canEdit)
                                <td class="px-3 py-2 text-right tabular-nums">{{ number_format($row['expense'], 2) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums font-semibold">{{ number_format($row['amount'] + $row['expense'], 2) }}</td>
                            @endif
                            <td class="px-3 py-2">{{ $row['sort_code'] }}</td>
                            <td class="px-3 py-2">{{ $row['account_number'] }}</td>
                            <td class="px-3 py-2">{{ $row['beneficiary_name'] }}</td>

                            @if($canEdit)
                                <td class="px-3 py-2">
                                    <input type="text" name="rows[{{ $row['guard_id'] }}][paid_by]"
                                           value="{{ $row['paid_by'] }}"
                                           class="w-32 rounded border border-gray-300 px-2 py-1">
                                </td>
                                <td class="px-3 py-2">
                                    <input type="text" name="rows[{{ $row['guard_id'] }}][paid_from_account]"
                                           value="{{ $row['paid_from_account'] }}"
                                           class="w-32 rounded border border-gray-300 px-2 py-1">
                                </td>
                                <td class="px-3 py-2">
                                    <input type="date" name="rows[{{ $row['guard_id'] }}][paid_on]"
                                           value="{{ $row['paid_on'] }}"
                                           data-autofill-today
                                           class="rounded border border-gray-300 px-2 py-1">
                                    <p data-paid-warning class="mt-1 text-[11px] text-amber-700" style="display:none">Saving will mark this guard's invoice as paid.</p>
                                </td>
                                <td class="px-3 py-2">
                                    <input type="text" name="rows[{{ $row['guard_id'] }}][remarks]"
                                           value="{{ $row['remarks'] }}"
                                           class="w-48 rounded border border-gray-300 px-2 py-1">
                                </td>
                            @else
                                <td class="px-3 py-2">{{ $row['paid_by'] }}</td>
                                <td class="px-3 py-2">{{ $row['paid_from_account'] }}</td>
                                <td class="px-3 py-2">{{ $row['paid_on'] }}</td>
                                <td class="px-3 py-2">{{ $row['remarks'] }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canEdit ? 13 : 11 }}" class="px-3 py-6 text-center text-gray-500">
                                No guards with shifts on this event.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot class="bg-gray-50 font-semibold text-gray-800">
                        <tr>
                            <td class="px-3 py-2 text-right">Totals</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format($totals['hours'], 2) }}</td>
                            <td></td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format($totals['amount'], 2) }}</td>
                            @if($canEdit)
                                <td class="px-3 py-2 text-right tabular-nums">{{ number_format($totals['expense'], 2) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ number_format($totals['amount'] + $totals['expense'], 2) }}</td>
                            @endif
                            <td colspan="7"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if($canEdit)
            <div class="mt-3 flex items-center gap-3">
                <button class="rounded bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-black">
                    Save Payment Details
                </button>
                <p class="text-xs text-gray-500">
                    Setting a "Paid On" date marks that guard's invoice for this event as paid.
                </p>
            </div>
        @endif
    </form>
</div>
@endsection
