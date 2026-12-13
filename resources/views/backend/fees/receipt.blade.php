<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Official Fee Receipt - {{ $payment->receipt_no }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #222; margin: 28px; }
        .receipt-box { max-width: 720px; margin: 0 auto; border: 2px solid #2c3e50; padding: 24px; }
        .header { border-bottom: 2px solid #2c3e50; padding-bottom: 12px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; }
        .header h2 { margin: 0; font-size: 20px; }
        .meta { font-size: 12px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #bbb; padding: 8px; text-align: left; }
        th { background: #f4f6f9; width: 32%; }
        .actions { margin-bottom: 16px; text-align: right; }
        .btn { background: #367fa9; color: #fff; border: 0; padding: 8px 14px; cursor: pointer; }
        .signatures { margin-top: 40px; display: flex; justify-content: space-between; font-size: 13px; }
        @media print { .actions { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="actions"><button type="button" class="btn" onclick="window.print()">Print / Save PDF</button></div>
    <div class="receipt-box">
        <div class="header">
            <div>
                <h2>{{ $appSettings['institute_settings']['name'] ?? config('app.name') }}</h2>
                <div class="meta">{{ $appSettings['institute_settings']['address'] ?? '' }} | {{ $appSettings['institute_settings']['phone_no'] ?? '' }}</div>
            </div>
            <div style="text-align: right;">
                <strong>OFFICIAL FEE RECEIPT</strong><br>
                <span class="meta">Receipt #: {{ $payment->receipt_no }}</span>
            </div>
        </div>

        <table>
            <tr><th>Student Name</th><td>{{ optional(optional($payment->invoice)->student)->name }}</td></tr>
            <tr><th>Registration No</th><td>{{ optional(optional($payment->invoice)->registration)->regi_no }}</td></tr>
            <tr><th>Grade / Year</th><td>{{ optional(optional($payment->invoice)->classInfo)->name }} ({{ optional(optional($payment->invoice)->academicYear)->title }})</td></tr>
            <tr><th>Invoice # / Description</th><td>{{ optional($payment->invoice)->invoice_no }} — {{ optional($payment->invoice)->title }}</td></tr>
            <tr><th>Payment Date</th><td>{{ $payment->paid_at ? $payment->paid_at->format('Y-m-d') : '' }}</td></tr>
            <tr><th>Payment Method &amp; Ref</th><td>{{ $payment->payment_method }} {{ $payment->reference_no ? '('.$payment->reference_no.')' : '' }}</td></tr>
            <tr><th>Amount Paid</th><td><strong>ETB {{ number_format($payment->amount, 2) }}</strong></td></tr>
            <tr><th>Remaining Invoice Balance</th><td>ETB {{ number_format(optional($payment->invoice)->balance ?? 0, 2) }}</td></tr>
            <tr><th>Received By</th><td>{{ optional($payment->receiver)->name ?: 'Accountant' }}</td></tr>
        </table>

        <div class="signatures">
            <div>Cashier / Accountant Signature: _____________________</div>
            <div>School Stamp</div>
        </div>
    </div>
</body>
</html>
