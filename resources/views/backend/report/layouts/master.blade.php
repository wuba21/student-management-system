<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <title>{{$headerData->reportFileName ?? $headerData->reportTitle }}</title>
    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <!-- Report CSS -->
    <link href="{{ asset(mix('/css/report.css')) }}" rel="stylesheet" type="text/css">
    <style>
        html {
            background-color: #eef2f7;
        }
        body {
            background-color: #eef2f7;
            color: {{ $text_color ?: '#1e293b' }};
            font-family: "Segoe UI", "Helvetica Neue", Arial, sans-serif;
            margin: 0;
        }
        .wrapper {
            background: {{ $background_color ?: '#ffffff' }};
            color: {{ $text_color ?: '#1e293b' }};
            max-width: 1120px;
            margin: 18px auto 28px auto;
            padding: 22px 26px;
            border-radius: 6px;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
        }
        .report {
            margin: 0;
        }
        .report-header {
            margin: 0 0 14px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #1e3a5f;
        }
        .report-header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .report-header-table td {
            vertical-align: middle;
            padding: 0;
        }
        .report-header-logo img {
            max-height: 56px;
            max-width: 220px;
            width: auto;
            height: auto;
        }
        .report-header-center {
            text-align: center;
        }
        .report-header-meta {
            text-align: right;
            vertical-align: top !important;
        }
        .report-header .print-date {
            position: static;
            display: inline-block;
            font-size: 11px;
            color: #475569;
            line-height: 1.4;
        }
        .institute-name {
            color: #0f172a;
            font-size: 20px;
            font-weight: 700;
            margin: 0 0 2px 0;
            letter-spacing: 0.3px;
        }
        .institute-address {
            color: #475569;
            font-size: 12px;
            margin: 0 0 6px 0;
        }
        .report-title {
            color: #1e3a5f;
            font-size: 15px;
            font-weight: 700;
            margin: 0 0 2px 0;
        }
        .report-subtitle {
            color: #334155;
            font-size: 12px;
            margin: 0;
        }
        .report-body .report-filter {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 4px solid #1e3a5f;
            padding: 6px 10px;
            margin-bottom: 12px;
            font-size: 12px;
            color: #1e293b;
        }
        .report-body .report-data {
            margin-bottom: 30px;
        }
        .report-body .report-data table.classic tr th,
        .report-body .report-data table.classic2 tr th,
        .report-body .report-data table.main-data tr th {
            background-color: #f1f5f9;
            color: #0f172a;
            border-color: #94a3b8;
            font-weight: 700;
        }
        .report-body .report-data table.classic tr th {
            padding: 4px 2px;
            font-size: 11px;
        }
        .report-body .report-data table.classic tr td {
            border-color: #cbd5e1;
            padding: 4px 2px;
            font-size: 11px;
            color: {{ $text_color ?: '#1e293b' }};
        }
        .report-body .report-data table.main-data tr th {
            border: 1px solid #cbd5e1;
            padding: 7px 6px;
        }
        .report-body .report-data table.main-data tr td {
            border: 1px solid #cbd5e1;
            padding: 6px;
            font-size: 11px;
            color: {{ $text_color ?: '#1e293b' }};
        }
        .report-body .report-data table tbody tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        td.green, .green {
            color: #15803d !important;
            background-color: #ecfdf5 !important;
            font-weight: 700;
        }
        td.red, .red {
            color: #b91c1c !important;
            background-color: #fef2f2 !important;
            font-weight: 700;
        }
        td.weekend, th.weekend, .weekend {
            color: #64748b !important;
            background-color: #f1f5f9 !important;
        }
        td.blue, .blue {
            color: #1d4ed8 !important;
            background-color: #eff6ff !important;
            font-weight: 700;
        }
        td.holiday, .holiday {
            color: #7e22ce !important;
            background-color: #faf5ff !important;
        }
        .report-authority {
            margin-top: 32px;
        }
        .report-authority .col-xs-4 {
            padding-top: 12px;
            text-align: center;
        }
        .report-authority h5 {
            border-top: 1px solid #475569;
            display: inline-block;
            min-width: 170px;
            padding-top: 6px;
            margin: 0 auto;
            font-size: 12px;
            color: #1e293b;
        }
        @media print {
            html, body {
                background-color: {{ $background_color ?: '#ffffff' }} !important;
            }
            .wrapper {
                max-width: 100%;
                margin: 0;
                padding: 0;
                border: none;
                border-radius: 0;
                box-shadow: none;
            }
        }
    </style>
    @yield("extraStyle")
</head>
<body>
<div class="no-print" style="background:#f4f6f9;border-bottom:1px solid #d2d6de;padding:10px 15px;display:flex;align-items:center;justify-content:space-between;font-family:sans-serif;">
    <div>
        <strong>{{ $headerData->reportTitle }}</strong>
        <span style="color:#666;font-size:12px;margin-left:8px;">Choose <b>Save as PDF</b> in the print dialog to download as a PDF file.</span>
    </div>
    <div>
        <button type="button" onclick="window.print();" style="background:#00a65a;color:#fff;border:none;padding:6px 14px;border-radius:3px;cursor:pointer;font-size:13px;">
            Save as PDF / Print
        </button>
        <button type="button" onclick="window.close();" style="background:#fff;color:#333;border:1px solid #ccc;padding:6px 12px;border-radius:3px;cursor:pointer;font-size:13px;margin-left:6px;">
            Close
        </button>
    </div>
</div>
<div class="wrapper">
    <!-- Main content -->
    <section class="report">
        <!-- report header -->
        @include('backend.report.layouts.header', ['reportTitle' => $headerData-> reportTitle,'reportSubTitle' => $headerData->reportSubTitle, 'showDate' => (isset($showDate) ? $showDate : true)])
        <!-- ./report header -->
        <!-- report body -->
        @yield('reportBody')
        <!-- /.report body -->
        <!-- report footer -->
{{--        @include('backend.report.layouts.footer')--}}
        <!-- /.report footer -->
    </section>
    <!-- /.content -->
</div>
<!-- ./wrapper -->
<!-- Extra js from child page -->
@yield("extraScript")
@if($printIt)
<script type="text/javascript">
    window.onload = function () {
        window.print();
    };
</script>
@endif
</body>
</html>