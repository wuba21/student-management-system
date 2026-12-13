<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Weekly Timetable - {{ $classInfo->name }} {{ $section->name }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #222; margin: 24px; }
        h2 { margin: 0 0 4px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #bbb; padding: 8px; text-align: left; }
        th { background: #f2f2f2; }
        .actions { margin-bottom: 12px; }
        @media print { .actions { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Print / Save PDF</button></div>
    <h2>{{ $appSettings['institute_settings']['name'] ?? config('app.name') }}</h2>
    <div><strong>Weekly Timetable:</strong> {{ $classInfo->name }} — Section {{ $section->name }} ({{ $academicYear->title }})</div>
    <table>
        <thead>
            <tr>
                <th>Day</th>
                <th>Period</th>
                <th>Time</th>
                <th>Subject</th>
                <th>Teacher</th>
                <th>Room</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $entry)
                <tr>
                    <td>{{ $days[$entry->day_of_week] ?? $entry->day_of_week }}</td>
                    <td>Period {{ $entry->period_number }}</td>
                    <td>{{ $entry->start_time }} - {{ $entry->end_time }}</td>
                    <td>{{ optional($entry->subject)->name }}</td>
                    <td>{{ optional($entry->teacher)->name ?: '-' }}</td>
                    <td>{{ $entry->room ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No timetable entries scheduled.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
