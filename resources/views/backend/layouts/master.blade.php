<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="@if(isset($appSettings['institute_settings']['name'])){{$appSettings['institute_settings']['name']}}@else{{config('app.name')}}@endif">
    <meta name="keywords" content="school,college,management,result,exam,attendance,account,hrm,library,payroll,hostel,admission,events">
    <meta name="author" content="{{ config('app.name') }}">
    <title>@if(isset($appSettings['institute_settings']['short_name'])){{$appSettings['institute_settings']['short_name']}}@else{{config('app.name')}}@endif | @yield('pageTitle')</title>
    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Favicon png -->
    <link rel="icon" type="image/png" href="{{ AppHelper::instituteAsset('favicon', 'images/favicon.png', $appSettings) }}">
    <link rel="shortcut icon" type="image/png" href="{{ AppHelper::instituteAsset('favicon', 'images/favicon.png', $appSettings) }}">
    <!-- Pace loading -->
    <script src="{{ asset(mix('/js/pace.js')) }}"></script>
    <link href="{{ asset(mix('/css/pace.css')) }}" rel="stylesheet" type="text/css">

    <!-- vendor libraries CSS -->
    <link href="{{ asset(mix('/css/vendor.css')) }}" rel="stylesheet" type="text/css">
    <!-- theme CSS -->
    <link href="{{ asset(mix('/css/theme.css')) }}" rel="stylesheet" type="text/css">
    <!-- app CSS -->
    <link href="{{ asset(mix('/css/app.css')) }}" rel="stylesheet" type="text/css">

    <!-- print CSS -->
    <link href="{{ asset(mix('/css/print.css')) }}" rel="stylesheet" type="text/css">

    <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
    <script>
        var hash = '{{session('user_session_sha1')}}';
        var institute_category = '{{$institute_category}}';
    </script>
   <!-- Child Page css goes here  -->
@yield("extraStyle")
<!-- Child Page css -->
<style>
    /* Clean, fast, modern UI polish */
    .content-wrapper { background-color: #f4f6f9; }
    .box {
        border-radius: 6px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        border-top-width: 3px;
        transition: box-shadow 0.18s ease;
    }
    .box-header.with-border {
        border-bottom: 1px solid #eef2f6;
        padding: 12px 15px;
    }
    .box-header .box-title {
        font-weight: 600;
        color: #1e293b;
    }
    .small-box {
        border-radius: 6px;
        overflow: hidden;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.08);
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }
    .small-box:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.12);
    }
    .btn {
        border-radius: 4px;
        font-weight: 500;
        transition: all 0.15s ease;
    }
    .table > thead > tr > th {
        background-color: #f8fafc;
        color: #334155;
        font-weight: 600;
        border-bottom: 2px solid #e2e8f0;
    }
    .main-sidebar .sidebar-menu > li > a {
        border-left: 3px solid transparent;
        transition: background-color 0.15s ease, border-left-color 0.15s ease, color 0.15s ease;
    }
    .main-sidebar .sidebar-menu > li.active > a,
    .main-sidebar .sidebar-menu > li > a:hover {
        border-left-color: #3c8dbc;
    }
    .main-sidebar .sidebar-menu .treeview-menu > li.active > a {
        color: #ffffff;
        font-weight: 600;
    }
    /* Clear required-field validation errors */
    .form-group.has-error .form-control,
    .form-group.has-error .select2-selection--single,
    .form-group.has-error .select2-selection--multiple {
        border-color: #dd4b39 !important;
    }
    .form-group em.error.help-block,
    .form-group span.help-block,
    .form-group .text-danger {
        font-style: normal;
        font-size: 12px;
        font-weight: 600;
        color: #dd4b39;
    }
    @media print {
        .box { box-shadow: none !important; }
    }
</style>
</head>

<body class="hold-transition skin-blue sidebar-mini fixed @yield('bodyCssClass')">
<div class="ajax-loader">
    <img class="loader2" src="{{ asset('/images/loader.svg') }}" alt="">
</div>

<!-- Site wrapper -->
<div class="wrapper">
    <!-- page header -->
@include('backend.partial.header')
<!-- / page header -->

    <!-- page aside left side bar -->
@include('backend.partial.leftsidebar')
<!-- / page aside left side bar -->
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Message -->
        @if (Session::has('success') || Session::has('error') || Session::has('warning'))
            <div class="no-print alert custom_alert @if (Session::has('success')) alert-success @elseif(Session::has('error')) alert-danger @else alert-warning @endif alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                @if (Session::has('success'))
                    <h5><i class="icon fa fa-check"></i>{!! Session::get('success') !!} </h5>
                @elseif(Session::has('error'))
                    <h5><i class="icon fa fa-ban"></i>{!! Session::get('error') !!} </h5>
                @else
                    <h5><i class="icon fa fa-warning"></i>{!! Session::get('warning') !!}</h5>
                @endif
            </div>
        @endif
        @if (Session::has('message'))
            <div class="alert  alert-success keepIt no-print">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <h5 style="font-weight: bold; font-size: large;"><i class="icon fa fa-check"></i>{!! Session::get('message') !!} </h5>
            </div>
    @endif
    <!-- ./Message -->
        <!-- BEGIN CHILD PAGE-->
    @yield('pageContent')
    <!-- END CHILD PAGE-->
    </div>
    <!-- /.content-wrapper -->

    <!-- footer -->
@include('backend.partial.footer')
<!-- / footer -->

    <!-- page aside right side bar -->
@include('backend.partial.rightsidebar')
<!-- / page aside right side bar -->

</div>
<!-- ./wrapper -->
<!-- webpack menifest js -->
<script src="{{ asset(mix('/js/manifest.js')) }}"></script>
<!-- vendor libaries js -->
<script src="{{ asset(mix('/js/vendor.js')) }}"></script>
@php
    $realtimeNotificationConfig = [
        'enabled' => config('broadcasting.default') === 'reverb',
        'key' => config('broadcasting.connections.reverb.key'),
        'host' => config('broadcasting.connections.reverb.options.host'),
        'port' => config('broadcasting.connections.reverb.options.port'),
        'scheme' => config('broadcasting.connections.reverb.options.scheme'),
        'userId' => auth()->id(),
        'authEndpoint' => url('/broadcasting/auth'),
        'csrfToken' => csrf_token(),
    ];
@endphp
<script>
    window.realtimeNotificationConfig = {!! json_encode($realtimeNotificationConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    window.notificationFeedUrl = @json(route('user.notification_unread', ['limit' => 5]));
</script>
<!-- theme js -->
<script src="{{ asset(mix('/js/theme.js')) }}"></script>
<!-- app js -->
<script src="{{ asset(mix('/js/app.js')) }}"></script>

<!-- Extra js from child page -->
@yield("extraScript")
<script>
    (function ($) {
        if (!$ || !$.fn || !$.fn.validate) {
            return;
        }
        $(document).ready(function () {
            $("form.validate-form, form#entryForm, form[novalidate], form:has([required])").each(function () {
                var $form = $(this);
                if ($form.data("validator") || $form.hasClass("myAction") || $form.attr("data-skip-validate") === "1") {
                    return;
                }
                if (!$form.find("[required]").length) {
                    return;
                }
                $form.attr("novalidate", "novalidate");
                $form.validate({
                    errorElement: "em",
                    ignore: function (index, element) {
                        var $el = $(element);
                        if ($el.hasClass("select2-hidden-accessible")) {
                            return !$el.next(".select2-container").is(":visible");
                        }
                        return $el.is(":hidden");
                    },
                    errorPlacement: function (error, element) {
                        error.addClass("help-block");
                        if (element.hasClass("select2-hidden-accessible") && element.next(".select2-container").length) {
                            error.insertAfter(element.next(".select2-container"));
                        } else if (element.parent(".input-group").length) {
                            error.insertAfter(element.parent(".input-group"));
                        } else {
                            error.insertAfter(element);
                        }
                    },
                    highlight: function (element) {
                        $(element).closest(".form-group").addClass("has-error").removeClass("has-success");
                    },
                    unhighlight: function (element) {
                        $(element).closest(".form-group").removeClass("has-error");
                    }
                });
            });

            $(document).on("change", "select.select2-hidden-accessible", function () {
                var validator = $(this).closest("form").data("validator");
                if (validator) {
                    validator.element(this);
                }
            });

            // Auto-highlight active leftsidebar item & open its parent treeview
            var currentPath = window.location.pathname.replace(/\/+$/, "");
            $(".main-sidebar .sidebar-menu a[href]").each(function () {
                var href = $(this).attr("href");
                if (!href || href === "#") {
                    return;
                }
                try {
                    var linkUrl = new URL(href, window.location.origin);
                    var linkPath = linkUrl.pathname.replace(/\/+$/, "");
                    if (linkPath === currentPath && (!linkUrl.search || linkUrl.search === window.location.search)) {
                        var $li = $(this).closest("li");
                        $li.addClass("active");
                        $li.parents("li.treeview").addClass("active menu-open");
                    }
                } catch (e) {}
            });
        });
    })(window.jQuery);
</script>
<!-- END JAVASCRIPT -->
</body>

</html>