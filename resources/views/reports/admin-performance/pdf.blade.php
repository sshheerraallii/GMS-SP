<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Admin Staff's Performance Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        .sub { color: #6b7280; font-size: 9px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 5px 6px; text-align: left; }
        th { background: #f9fafb; font-size: 9px; text-transform: uppercase; letter-spacing: .03em; color: #6b7280; }
        .num { text-align: right; }
        .role { color: #6b7280; font-size: 8px; }
        tfoot td { font-weight: bold; background: #f9fafb; }
    </style>
</head>
<body>
    <h1>Admin Staff's Performance Report</h1>
    <div class="sub">
        Week {{ $week['label'] }} — Monday to Sunday, UK time.
        Hours count in the week the booking was made. Generated {{ now()->timezone('Europe/London')->format('D j M Y, H:i') }} UK.
    </div>

    <table>
        <thead>
            <tr>
                <th>Admin</th>
                <th class="num">Hours booked</th>
                <th class="num">Shifts</th>
                <th class="num">Tasks done</th>
                <th class="num">Handed over</th>
                <th class="num">Received</th>
                <th class="num">Handoffs</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>{{ $row['name'] }}<div class="role">{{ $row['roles'] }}</div></td>
                    <td class="num">{{ number_format($row['hours_booked'], 2) }}</td>
                    <td class="num">{{ $row['shifts_booked'] }}</td>
                    <td class="num">{{ $row['tasks_done'] }}</td>
                    <td class="num">{{ $row['tasks_passed'] }}</td>
                    <td class="num">{{ $row['tasks_received'] }}</td>
                    <td class="num">{{ $row['handoffs'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Nothing recorded for this week.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td>Total — {{ $totals['admins'] }} admins</td>
                <td class="num">{{ number_format($totals['hours_booked'], 2) }}</td>
                <td class="num">{{ $totals['shifts_booked'] }}</td>
                <td class="num">{{ $totals['tasks_done'] }}</td>
                <td class="num">{{ $totals['tasks_passed'] }}</td>
                <td class="num">{{ $totals['tasks_received'] }}</td>
                <td class="num">{{ $totals['handoffs'] }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
