@extends('backend.layouts.master')

@section('pageTitle') SMS Gateways @endsection

@section('pageContent')
    <section class="content-header">
        <h1>SMS Gateways</h1>
        <ol class="breadcrumb">
            <li><a href="{{ URL::route('user.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
            <li class="active">SMS Gateways</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <form novalidate class="validate-form" action="{{ URL::route('settings.sms_gateway') }}" method="post">
                    @csrf
                    <div class="box box-info">
                        <div class="box-header with-border">
                            <h3 class="box-title">Twilio Configuration</h3>
                        </div>
                        <div class="box-body">
                            <p>Enter your Twilio Account SID, Auth Token, and sending number in E.164 format.</p>

                            <div class="form-group">
                                <label for="account_sid">Account SID</label>
                                <input id="account_sid" type="text" name="account_sid" class="form-control"
                                       value="{{ old('account_sid', $smsGateway['account_sid']) }}" maxlength="34" required>
                                <span class="text-danger">{{ $errors->first('account_sid') }}</span>
                            </div>

                            <div class="form-group">
                                <label for="auth_token">Auth Token</label>
                                <input id="auth_token" type="password" name="auth_token" class="form-control"
                                       autocomplete="new-password" maxlength="255"
                                       @if(!$smsGateway['has_auth_token']) required @endif>
                                @if($smsGateway['has_auth_token'])
                                    <p class="help-block">An Auth Token is saved. Leave this blank to keep it unchanged.</p>
                                @endif
                                <span class="text-danger">{{ $errors->first('auth_token') }}</span>
                            </div>

                            <div class="form-group">
                                <label for="from_number">Twilio From Number</label>
                                <input id="from_number" type="text" name="from_number" class="form-control"
                                       value="{{ old('from_number', $smsGateway['from_number']) }}"
                                       placeholder="+15551234567" maxlength="16" required>
                                <span class="text-danger">{{ $errors->first('from_number') }}</span>
                            </div>

                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="enabled" value="1"
                                           @if($smsGateway['enabled']) checked @endif>
                                    Enable Twilio SMS gateway
                                </label>
                                <span class="text-danger">{{ $errors->first('enabled') }}</span>
                            </div>
                        </div>
                        <div class="box-footer">
                            <button type="submit" class="btn btn-info pull-right">
                                <i class="fa fa-check-circle"></i> Save
                            </button>
                        </div>
                    </div>
                </form>

                @if($smsGateway['has_auth_token'])
                    <form novalidate class="validate-form" action="{{ URL::route('settings.sms_gateway_test') }}" method="post">
                        @csrf
                        <div class="box">
                            <div class="box-header with-border">
                                <h3 class="box-title">Send Test SMS</h3>
                            </div>
                            <div class="box-body">
                                <div class="form-group">
                                    <label for="test_phone">Recipient Number</label>
                                    <input id="test_phone" type="text" name="test_phone" class="form-control"
                                           value="{{ old('test_phone') }}" placeholder="+251911223344" maxlength="16" required>
                                    <span class="text-danger">{{ $errors->first('test_phone') }}</span>
                                </div>
                            </div>
                            <div class="box-footer">
                                <button type="submit" class="btn btn-default pull-right"
                                        @if(!$smsGateway['enabled']) disabled @endif>
                                    <i class="fa fa-paper-plane"></i> Send Test SMS
                                </button>
                            </div>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </section>
@endsection

@section('extraScript')
<script type="text/javascript">
    $(document).ready(function () {
        Generic.initCommonPageJS();
    });
</script>
@endsection
