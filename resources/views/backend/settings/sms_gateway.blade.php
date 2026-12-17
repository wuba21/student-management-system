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
                            <h3 class="box-title">SMS Gateway Configuration</h3>
                        </div>
                        <div class="box-body">
                            <p>Select your SMS provider (AfroMessage for Ethiopia, Custom HTTP API, or Twilio) and enter the credentials.</p>

                            <div class="form-group">
                                <label for="provider">SMS Provider</label>
                                <select id="provider" name="provider" class="form-control">
                                    @foreach(($providers ?? ['twilio' => 'Twilio']) as $key => $label)
                                        <option value="{{ $key }}" {{ old('provider', $smsGateway['provider'] ?? 'twilio') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <span class="text-danger">{{ $errors->first('provider') }}</span>
                            </div>

                            <div class="form-group sms-field sms-field-twilio sms-field-afromessage">
                                <label for="account_sid" id="account_sid_label">Account SID / Identifier ID</label>
                                <input id="account_sid" type="text" name="account_sid" class="form-control"
                                       value="{{ old('account_sid', $smsGateway['account_sid']) }}" maxlength="64">
                                <span class="text-danger">{{ $errors->first('account_sid') }}</span>
                            </div>

                            <div class="form-group">
                                <label for="auth_token">Auth Token / API Key</label>
                                <input id="auth_token" type="password" name="auth_token" class="form-control"
                                       autocomplete="new-password" maxlength="255"
                                       @if(!$smsGateway['has_auth_token']) required @endif>
                                @if($smsGateway['has_auth_token'])
                                    <p class="help-block">An API key / Auth Token is saved. Leave blank to keep it unchanged.</p>
                                @endif
                                <span class="text-danger">{{ $errors->first('auth_token') }}</span>
                            </div>

                            <div class="form-group sms-field sms-field-twilio">
                                <label for="from_number">From Number (E.164, e.g. +15551234567)</label>
                                <input id="from_number" type="text" name="from_number" class="form-control"
                                       value="{{ old('from_number', $smsGateway['from_number']) }}"
                                       placeholder="+15551234567" maxlength="16">
                                <span class="text-danger">{{ $errors->first('from_number') }}</span>
                            </div>

                            <div class="form-group sms-field sms-field-afromessage sms-field-custom_http">
                                <label for="sender_id">Sender Name / Short Code (e.g. TMHS)</label>
                                <input id="sender_id" type="text" name="sender_id" class="form-control"
                                       value="{{ old('sender_id', $smsGateway['sender_id'] ?? '') }}"
                                       placeholder="TMHS" maxlength="60">
                                <span class="text-danger">{{ $errors->first('sender_id') }}</span>
                            </div>

                            <div class="form-group sms-field sms-field-afromessage sms-field-custom_http">
                                <label for="api_url">API Endpoint URL <small class="text-muted">(leave default for AfroMessage)</small></label>
                                <input id="api_url" type="url" name="api_url" class="form-control"
                                       value="{{ old('api_url', $smsGateway['api_url'] ?? '') }}"
                                       placeholder="https://api.afromessage.com/api/send" maxlength="255">
                                <span class="text-danger">{{ $errors->first('api_url') }}</span>
                            </div>

                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="enabled" value="1"
                                           @if($smsGateway['enabled']) checked @endif>
                                    Enable SMS notifications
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
        function syncSmsProviderFields() {
            var provider = $('#provider').val() || 'twilio';
            $('.sms-field').hide();
            $('.sms-field-' + provider).show();
            $('#account_sid_label').text(provider === 'afromessage' ? 'AfroMessage Identifier ID (optional)' : 'Account SID');
        }
        $('#provider').on('change', syncSmsProviderFields);
        syncSmsProviderFields();
    });
</script>
@endsection
