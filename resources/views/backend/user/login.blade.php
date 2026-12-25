<!-- Master page  -->
@extends('backend.layouts.front_master')

<!-- Page title -->
@section('pageTitle') Login @endsection
<!-- End block -->

<!-- Page body extra class -->
@section('bodyCssClass') login-page @endsection
<!-- End block -->

@section('extraStyle')
    <style>
        body.login-page {
            min-height: 100vh;
            background: linear-gradient(135deg, #e8eef7 0%, #f4f7fb 50%, #e1eaf5 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .login-shell {
            width: 100%;
            max-width: 920px;
            margin: 0 auto;
        }
        .login-card {
            display: flex;
            background: #ffffff;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 18px 45px rgba(15, 38, 72, 0.14);
        }
        .login-brand-panel {
            flex: 0 0 44%;
            background: linear-gradient(160deg, #0b3c75 0%, #15559c 60%, #0f4c81 100%);
            color: #ffffff;
            padding: 42px 34px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }
        .login-brand-panel::after {
            content: "";
            position: absolute;
            right: -60px;
            bottom: -60px;
            width: 200px;
            height: 200px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.06);
            pointer-events: none;
        }
        .brand-logo-wrap {
            background: rgba(255, 255, 255, 0.96);
            border-radius: 10px;
            padding: 12px 16px;
            display: inline-block;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.12);
            margin-bottom: 24px;
        }
        .brand-logo-wrap img {
            max-height: 46px;
            width: auto;
            display: block;
        }
        .brand-title {
            font-size: 24px;
            font-weight: 700;
            line-height: 1.25;
            margin: 0 0 10px;
            color: #ffffff;
        }
        .brand-subtitle {
            font-size: 13.5px;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.86);
            margin: 0 0 24px;
        }
        .brand-highlights {
            list-style: none;
            padding: 0;
            margin: 0;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.92);
        }
        .brand-highlights li {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .brand-highlights i {
            width: 24px;
            height: 24px;
            line-height: 24px;
            text-align: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.16);
            color: #fde68a;
            font-size: 12px;
        }
        .brand-footer-note {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.7);
            margin-top: 24px;
            position: relative;
            z-index: 1;
        }
        .login-form-panel {
            flex: 1;
            padding: 40px 38px 32px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .login-mobile-logo {
            display: none;
            text-align: center;
            margin-bottom: 18px;
        }
        .login-mobile-logo img {
            max-height: 50px;
            width: auto;
        }
        .login-heading {
            font-size: 22px;
            font-weight: 700;
            color: #0f2648;
            margin: 0 0 6px;
            text-align: center;
        }
        .login-subheading {
            font-size: 13px;
            color: #64748b;
            margin: 0 0 24px;
            text-align: center;
        }
        .login-form-panel .form-group {
            margin-bottom: 18px;
        }
        .login-form-panel label.field-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
            display: block;
        }
        .login-form-panel .form-control {
            height: 44px;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            padding-left: 38px;
            padding-right: 40px;
            font-size: 14px;
            box-shadow: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .login-form-panel .form-control:focus {
            border-color: #15559c;
            box-shadow: 0 0 0 3px rgba(21, 85, 156, 0.12);
        }
        .input-icon-wrap {
            position: relative;
        }
        .input-icon-left {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 14px;
            pointer-events: none;
            z-index: 2;
        }
        .password-toggle-btn {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #64748b;
            padding: 4px 8px;
            cursor: pointer;
            z-index: 2;
        }
        .password-toggle-btn:hover {
            color: #0b3c75;
        }
        .login-meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 4px 0 20px;
        }
        .login-meta-row .checkbox.icheck {
            margin: 0;
        }
        .login-meta-row .checkbox.icheck label {
            padding-left: 0;
            font-size: 13px;
            color: #475569;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .login-meta-row a.forgot-link {
            font-size: 13px;
            font-weight: 600;
            color: #15559c;
            float: none;
            margin-top: 0;
        }
        .login-meta-row a.forgot-link:hover {
            text-decoration: underline;
        }
        .login-button {
            background: linear-gradient(135deg, #0b3c75 0%, #15559c 100%) !important;
            border: none !important;
            border-radius: 7px !important;
            height: 44px;
            font-size: 15px !important;
            font-weight: 600 !important;
            letter-spacing: 0.2px;
            color: #ffffff !important;
            box-shadow: 0 6px 16px rgba(11, 60, 117, 0.22);
            transition: transform 0.12s ease, box-shadow 0.15s ease;
        }
        .login-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(11, 60, 117, 0.28);
        }
        .login-quick-links {
            margin-top: 20px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            flex-wrap: wrap;
        }
        .login-quick-links a {
            font-size: 13px;
            font-weight: 500;
            color: #15559c;
            text-decoration: none;
        }
        .login-quick-links a:hover {
            text-decoration: underline;
        }
        .login-copyright {
            text-align: center;
            font-size: 12px;
            color: #64748b;
            margin-top: 14px;
        }
        @media (max-width: 767px) {
            .login-card {
                flex-direction: column;
                max-width: 440px;
                margin: 0 auto;
            }
            .login-brand-panel {
                display: none;
            }
            .login-mobile-logo {
                display: block;
            }
            .login-form-panel {
                padding: 30px 24px 26px;
            }
        }
    </style>
@endsection

<!-- BEGIN PAGE CONTENT-->
@section('pageContent')
    <div class="login-shell">
        @if (Session::has('success') || Session::has('error') || Session::has('warning'))
            <div class="alert @if (Session::has('success')) alert-success @elseif(Session::has('error')) alert-danger @else alert-warning @endif alert-dismissible" style="border-radius:8px; margin-bottom:16px;">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                @if (Session::has('success'))
                    <h5 style="margin:0;"><i class="icon fa fa-check"></i> {{ Session::get('success') }}</h5>
                @elseif(Session::has('error'))
                    <h5 style="margin:0;"><i class="icon fa fa-ban"></i> {{ Session::get('error') }}</h5>
                @else
                    <h5 style="margin:0;"><i class="icon fa fa-warning"></i> {{ Session::get('warning') }}</h5>
                @endif
            </div>
        @endif

        <div class="login-card">
            <div class="login-brand-panel">
                <div>
                    <a href="/" class="brand-logo-wrap">
                        <img src="{{ AppHelper::instituteAsset('logo', 'images/logo-lg.png', $appSettings) }}" alt="{{ $appSettings['institute_settings']['name'] ?? 'School Logo' }}">
                    </a>
                    <h1 class="brand-title">{{ $appSettings['institute_settings']['name'] ?? 'TINISHU METTI HIGH SCHOOL' }}</h1>
                    <p class="brand-subtitle">
                        Unified School Management Portal for students, parents, teachers, and administration.
                    </p>
                    <ul class="brand-highlights">
                        <li><i class="fa fa-graduation-cap"></i> Academic Records, Exams &amp; Report Cards</li>
                        <li><i class="fa fa-calendar-check-o"></i> Daily Attendance &amp; Class Timetable</li>
                        <li><i class="fa fa-money"></i> Fees, Payroll &amp; Official Documents</li>
                    </ul>
                </div>
                <div class="brand-footer-note">
                    Secure Portal &middot; Authorized Access Only
                </div>
            </div>

            <div class="login-form-panel">
                <div class="login-mobile-logo">
                    <a href="/">
                        <img src="{{ AppHelper::instituteAsset('logo', 'images/logo-lg.png', $appSettings) }}" alt="{{ $appSettings['institute_settings']['name'] ?? 'School Logo' }}">
                    </a>
                </div>

                <h2 class="login-heading">@lang('backend.sign_in')</h2>
                <p class="login-subheading">@lang('backend.login_prompt')</p>

                <form novalidate id="loginForm" action="{{URL::Route('login')}}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group">
                        <label class="field-label" for="loginUsername">@lang('backend.username')</label>
                        <div class="input-icon-wrap">
                            <i class="fa fa-user input-icon-left"></i>
                            <input id="loginUsername" autofocus type="text" class="form-control" name="username" value="{{ old('username') }}" placeholder="@lang('backend.username')" required minlength="5" maxlength="255">
                        </div>
                        <span class="text-danger small">{{ $errors->first('username') }}</span>
                    </div>

                    <div class="form-group">
                        <label class="field-label" for="loginPassword">@lang('backend.password')</label>
                        <div class="input-icon-wrap">
                            <i class="fa fa-lock input-icon-left"></i>
                            <input id="loginPassword" type="password" class="form-control" name="password" placeholder="@lang('backend.password')" required minlength="6" maxlength="255">
                            <button type="button" class="password-toggle-btn" id="toggleLoginPassword" aria-label="Toggle password visibility" title="Show / Hide password">
                                <i class="fa fa-eye"></i>
                            </button>
                        </div>
                        <span class="text-danger small">{{ $errors->first('password') }}</span>
                    </div>

                    <div class="login-meta-row">
                        <div class="checkbox icheck">
                            <label>
                                <input name="remember" type="checkbox"> @lang('backend.remember_me')
                            </label>
                        </div>
                        <a href="{{URL::Route('forgot')}}" class="forgot-link">@lang('backend.forgot_password')</a>
                    </div>

                    <button type="submit" class="btn btn-lg btn-block btn-flat login-button">@lang('backend.sign_in')</button>
                </form>

                <div class="login-quick-links">
                    <a href="{{ route('admissions.index') }}">
                        <i class="fa fa-graduation-cap"></i> Online Admissions
                    </a>
                    <span class="text-muted">&bull;</span>
                    <a href="{{ route('report.marksheet_pub') }}">
                        <i class="fa fa-file-text-o"></i> Online Result
                    </a>
                </div>
            </div>
        </div>

        <div class="login-copyright">
            &copy; {{ date('Y') }} {{ $appSettings['institute_settings']['name'] ?? 'TINISHU METTI HIGH SCHOOL' }} &middot; School Management System
        </div>
    </div>
@endsection
<!-- END PAGE CONTENT-->

<!-- BEGIN PAGE JS-->
@section('extraScript')
    <script type="text/javascript">
        $(document).ready(function () {
            Login.init();

            $('#toggleLoginPassword').on('click', function () {
                var $input = $('#loginPassword');
                var $icon = $(this).find('i');
                if ($input.attr('type') === 'password') {
                    $input.attr('type', 'text');
                    $icon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    $input.attr('type', 'password');
                    $icon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });
        });
    </script>
@endsection
<!-- END PAGE JS-->
