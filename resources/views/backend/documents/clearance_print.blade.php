<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Transfer &amp; Clearance Certificate - {{ $clearance->clearance_no }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #222; margin: 32px; }
        .cert { max-width: 740px; margin: 0 auto; border: 2px solid #2c3e50; padding: 28px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #bbb; padding: 8px; text-align: left; }
        th { background: #f4f6f9; width: 35%; }
        .actions { text-align: right; margin-bottom: 16px; }
        .signatures { margin-top: 48px; display: flex; justify-content: space-between; font-size: 13px; }
        @media print { .actions { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Print / Save PDF</button></div>
    <div class="cert">
        <div style="text-align:center; border-bottom: 2px solid #2c3e50; padding-bottom: 12px;">
            <h2 style="margin:0;">{{ $appSettings['institute_settings']['name'] ?? config('app.name') }}</h2>
            <div>{{ $appSettings['institute_settings']['address'] ?? '' }}</div>
            <h3 style="margin-top:10px;">STUDENT CLEARANCE &amp; {{ $clearance->clearance_type }} CERTIFICATE</h3>
            <div>Certificate No: <strong>{{ $clearance->clearance_no }}</strong> | Status: <strong>{{ $clearance->status }}</strong></div>
        </div>

        <table>
            <tr><th>Student Full Name</th><td>{{ optional($clearance->student)->name }}</td></tr>
            <tr><th>Registration No</th><td>{{ optional($clearance->registration)->regi_no }}</td></tr>
            <tr><th>Grade &amp; Section</th><td>{{ optional(optional($clearance->registration)->class)->name }} — {{ optional(optional($clearance->registration)->section)->name }}</td></tr>
            <tr><th>Academic Year</th><td>{{ optional($clearance->academicYear)->title }}</td></tr>
            <tr><th>Tuition &amp; Fee Clearance</th><td>{{ $clearance->fee_cleared ? 'CLEARED (No unpaid balance)' : 'PENDING (Unpaid fee balance exists)' }}</td></tr>
            <tr><th>Library Clearance</th><td>{{ $clearance->library_cleared ? 'CLEARED (All books returned)' : 'PENDING (Unreturned library books exist)' }}</td></tr>
            @if($clearance->destination_school)
                <tr><th>Destination School</th><td>{{ $clearance->destination_school }}</td></tr>
            @endif
            @if($clearance->reason)
                <tr><th>Remarks</th><td>{{ $clearance->reason }}</td></tr>
            @endif
            <tr><th>Issue Date</th><td>{{ $clearance->issued_date ? $clearance->issued_date->format('Y-m-d') : '' }}</td></tr>
        </table>

        <div class="signatures">
            <div>Registrar / Principal: _______________________</div>
            <div>Finance &amp; Library Seal: _______________________</div>
        </div>
    </div>
</body>
</html>
