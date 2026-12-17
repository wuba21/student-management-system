@extends('backend.layouts.master')

@section('pageTitle') Online Payment Gateways @endsection

@section('pageContent')
    <section class="content-header">
        <h1>Online Payment Gateways <small>Chapa &amp; Telebirr (ETB)</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ URL::route('user.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
            <li class="active">Payment Gateways</li>
        </ol>
    </section>

    <section class="content">
        <form action="{{ URL::route('settings.payment_gateways') }}" method="POST">
            @csrf
            <div class="row">
                <div class="col-md-6">
                    <div class="box box-info">
                        <div class="box-header with-border">
                            <h3 class="box-title">Chapa (Telebirr / CBE Birr / Card)</h3>
                        </div>
                        <div class="box-body">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" class="dont-style" name="chapa_enabled" value="1" {{ !empty($gatewayConfig['chapa']['enabled']) ? 'checked' : '' }}>
                                    Enable Chapa Online Checkout
                                </label>
                            </div>
                            <div class="form-group">
                                <label>Chapa Secret Key</label>
                                <input type="password" name="chapa_secret_key" class="form-control" autocomplete="new-password" placeholder="{{ !empty($gatewayConfig['chapa']['secret_key']) ? 'Saved (leave blank to keep)' : 'CHASECK-...' }}">
                            </div>
                            <div class="form-group">
                                <label>Chapa Webhook Secret</label>
                                <input type="password" name="chapa_webhook_secret" class="form-control" autocomplete="new-password" placeholder="{{ !empty($gatewayConfig['chapa']['webhook_secret']) ? 'Saved (leave blank to keep)' : 'Webhook signature secret' }}">
                            </div>
                            <div class="form-group">
                                <label>Chapa Base URL</label>
                                <input type="url" name="chapa_base_url" class="form-control" value="{{ old('chapa_base_url', $gatewayConfig['chapa']['base_url']) }}">
                            </div>
                            <p class="help-block">Webhook URL to set in Chapa dashboard: <code>{{ route('fees.webhook', 'chapa') }}</code></p>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="box box-success">
                        <div class="box-header with-border">
                            <h3 class="box-title">Telebirr Direct Merchant API</h3>
                        </div>
                        <div class="box-body">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" class="dont-style" name="telebirr_enabled" value="1" {{ !empty($gatewayConfig['telebirr']['enabled']) ? 'checked' : '' }}>
                                    Enable Telebirr Direct Checkout
                                </label>
                            </div>
                            <div class="form-group">
                                <label>Merchant App ID</label>
                                <input type="text" name="telebirr_app_id" class="form-control" value="{{ old('telebirr_app_id', $gatewayConfig['telebirr']['app_id']) }}">
                            </div>
                            <div class="form-group">
                                <label>Short Code</label>
                                <input type="text" name="telebirr_short_code" class="form-control" value="{{ old('telebirr_short_code', $gatewayConfig['telebirr']['short_code']) }}">
                            </div>
                            <div class="form-group">
                                <label>Telebirr App Key</label>
                                <input type="password" name="telebirr_app_key" class="form-control" autocomplete="new-password" placeholder="{{ !empty($gatewayConfig['telebirr']['app_key']) ? 'Saved (leave blank to keep)' : 'Merchant signing key' }}">
                            </div>
                            <div class="form-group">
                                <label>Telebirr Webhook Secret</label>
                                <input type="password" name="telebirr_webhook_secret" class="form-control" autocomplete="new-password" placeholder="{{ !empty($gatewayConfig['telebirr']['webhook_secret']) ? 'Saved (leave blank to keep)' : 'Webhook verification secret' }}">
                            </div>
                            <div class="form-group">
                                <label>Telebirr Base URL</label>
                                <input type="url" name="telebirr_base_url" class="form-control" value="{{ old('telebirr_base_url', $gatewayConfig['telebirr']['base_url']) }}">
                            </div>
                            <p class="help-block">Webhook URL: <code>{{ route('fees.webhook', 'telebirr') }}</code></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="box">
                <div class="box-footer">
                    <button type="submit" class="btn btn-primary pull-right"><i class="fa fa-check-circle"></i> Save Gateway Settings</button>
                </div>
            </div>
        </form>
    </section>
@endsection
