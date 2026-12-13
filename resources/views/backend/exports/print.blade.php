<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        body { color: #222; font: 14px Arial, sans-serif; margin: 24px; }
        h1 { font-size: 22px; margin-bottom: 4px; }
        .print-actions { margin: 16px 0; }
        button { background: #367fa9; border: 0; color: white; cursor: pointer; padding: 9px 14px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #bbb; padding: 7px; text-align: left; }
        th { background: #f1f1f1; }
        @media print {
            body { margin: 0; }
            .print-actions { display: none; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p>Generated {{ now()->format('Y-m-d H:i:s') }}</p>
    <div class="print-actions"><button type="button" onclick="window.print()">Print / Save as PDF</button></div>
    <table>
        <thead><tr>@foreach($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr>@foreach($row as $value)<td>{{ $value }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($headings) }}">No records found.</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
