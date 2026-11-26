<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * V8-P4: Excel copy of the admin performance report — one row per admin for
 * the week on screen. No money anywhere on this report.
 */
class AdminPerformanceExport implements FromCollection, WithHeadings, ShouldAutoSize, WithTitle
{
    public function __construct(
        protected Collection $rows,
        protected string $weekLabel = ''
    ) {
    }

    public function collection(): Collection
    {
        return $this->rows->map(fn (array $r) => [
            'Admin'          => $r['name'],
            'Role'           => $r['roles'],
            'Hours booked'   => number_format((float) $r['hours_booked'], 2, '.', ''),
            'Shifts booked'  => $r['shifts_booked'],
            'Tasks created'  => $r['tasks_created'],
            'Tasks completed' => $r['tasks_done'],
            'Tasks handed over' => $r['tasks_passed'],
            'Tasks received' => $r['tasks_received'],
            'Handoffs'       => $r['handoffs'],
        ])->values();
    }

    public function headings(): array
    {
        return [
            'Admin', 'Role', 'Hours booked', 'Shifts booked', 'Tasks created',
            'Tasks completed', 'Tasks handed over', 'Tasks received', 'Handoffs',
        ];
    }

    public function title(): string
    {
        return 'Week ' . ($this->weekLabel ?: 'report');
    }
}
