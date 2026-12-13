<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Employee Payslip - {{ optional($item->employee)->name }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #222; margin: 28px; }
        .slip { max-width: 700px; margin: 0 auto; border: 2px solid #2c3e50; padding: 24px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #bbb; padding: 8px; text-align: left; }
        th { background: #f4f6f9; width: 45%; }
        .actions { margin-bottom: 14px; text-align: right; }
        @media print { .actions { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Print / Save PDF</button></div>
    <div class="slip">
        <h2>{{ $appSettings['institute_settings']['name'] ?? config('app.name') }}</h2>
        <div><strong>PAYSLIP:</strong> {{ optional($item->payrollRun)->title }}</div>
        <table>
            <tr><th>Employee Name</th><td>{{ optional($item->employee)->name }}</td></tr>
            <tr><th>ID Card / Designation</th><td>{{ optional($item->employee)->id_card }} — {{ optional($item->employee)->designation }}</td></tr>
            <tr><th>Basic Salary</th><td>ETB {{ number_format($item->basic_salary, 2) }}</td></tr>
            <tr><th>Allowances (Housing/Transport/Position)</th><td>ETB {{ number_format($item->total_allowances, 2) }}</td></tr>
            <tr><th>Gross Pay</th><td><strong>ETB {{ number_format($item->gross_pay, 2) }}</strong></td></tr>
            <tr><th>Income Tax Deduction</th><td>ETB {{ number_format($item->income_tax, 2) }}</td></tr>
            <tr><th>Employee Pension Contribution</th><td>ETB {{ number_format($item->pension_deduction, 2) }}</td></tr>
            <tr><th>Other Deductions</th><td>ETB {{ number_format($item->other_deductions, 2) }}</td></tr>
            <tr><th>Net Salary Payable</th><td><strong>ETB {{ number_format($item->net_pay, 2) }}</strong></td></tr>
            <tr><th>Payment Status / Date</th><td>{{ $item->payment_status }} {{ $item->paid_at ? '('.$item->paid_at->format('Y-m-d').')' : '' }}</td></tr>
        </table>
    </div>
</body>
</html>
