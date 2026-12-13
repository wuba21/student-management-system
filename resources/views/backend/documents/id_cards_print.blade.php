<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Student ID Cards</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #fff; }
        .actions { margin-bottom: 16px; }
        .grid { display: flex; flex-wrap: wrap; gap: 16px; }
        .card { width: 320px; border: 2px solid #1f4e79; border-radius: 6px; padding: 12px; page-break-inside: avoid; }
        .card-header { background: #1f4e79; color: #fff; padding: 8px; border-radius: 4px; font-weight: bold; font-size: 13px; text-align: center; }
        .card-body { display: flex; gap: 10px; margin-top: 10px; font-size: 12px; }
        .photo { width: 72px; height: 86px; object-fit: cover; border: 1px solid #999; }
        .info p { margin: 3px 0; }
        @media print { .actions { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Print / Save PDF</button></div>
    <div class="grid">
        @foreach($registrations as $reg)
            <div class="card">
                <div class="card-header">{{ $appSettings['institute_settings']['name'] ?? config('app.name') }}<br><small>STUDENT IDENTITY CARD</small></div>
                <div class="card-body">
                    <img class="photo" src="@if(optional($reg->student)->photo){{ asset('storage/student/'.$reg->student->photo) }}@else{{ asset('images/avatar.jpg') }}@endif" alt="Photo">
                    <div class="info">
                        <p><strong>{{ optional($reg->student)->name }}</strong></p>
                        <p>Regi No: <code>{{ $reg->regi_no }}</code></p>
                        <p>Grade: {{ optional($reg->class)->name }}</p>
                        <p>Section: {{ optional($reg->section)->name }} | Roll: {{ $reg->roll_no }}</p>
                        <p>Year: {{ optional($reg->acYear)->title }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</body>
</html>
