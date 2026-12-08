<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <title>{{$headerData->reportFileName ?? $headerData->reportTitle }}</title>
    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <!-- Report CSS -->
    <link href="{{ asset(mix('/css/report.css')) }}" rel="stylesheet" type="text/css">
    <style>
        @if($text_color)
            *,
            *:before,
            *:after {
                color: {{$text_color}} !important;
            }
        @endif
        @if($background_color)
            html, body{
                 background-color: {{$background_color}} !important;
            }
        @endif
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