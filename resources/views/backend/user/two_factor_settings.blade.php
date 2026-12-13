@extends('backend.layouts.master')

@section('pageTitle') Two-factor authentication @endsection

@section('pageContent')
    <section class="content-header">
        <h1>Two-factor authentication <small>Account Security</small></h1>
    </section>
    <section class="content">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        @if (!$enabled)
            <div class="box box-warning">
                <div class="box-header with-border"><h3 class="box-title">Set up an authenticator app</h3></div>
                <div class="box-body">
                    <p>Scan this QR code with your authenticator app. The QR is generated locally and is not sent to an external service.</p>
                    <p><img src="{{ $qrCodeDataUri }}" alt="Authenticator setup QR code" width="256" height="256"></p>
                    <ol>
                        <li>Open an authenticator app and add a time-based one-time password account.</li>
                        <li>Scan the QR code above, or enter the details manually.</li>
                        <li>Enter this account name: <strong>{{ auth()->user()->email ?: auth()->user()->username }}</strong></li>
                        <li>Enter this setup key: <code>{{ $secret }}</code></li>
                        <li>Enter the current 6-digit code from the app to confirm setup.</li>
                    </ol>
                    <p class="help-block">If a code is rejected, make sure your phone's date and time are set automatically, and use the code from this account before it expires.</p>
                    <p class="help-block">If the setup key was recently replaced, refresh this page and scan the updated QR code. Codes from the previous key will not work.</p>
                    <p class="help-block">Setup key (also accepted as an authenticator URI): <code>{{ $provisioningUri }}</code></p>
                    <form method="POST" action="{{ route('two_factor.regenerate_setup') }}" class="form-inline">
                        @csrf
                        <button class="btn btn-warning" type="submit"
                                onclick="return confirm('Generate a new setup key? The current key and any authenticator entry using it will stop working.')">
                            Generate a new setup key
                        </button>
                    </form>
                    <form method="POST" action="{{ route('two_factor.confirm') }}" class="form-inline">
                        @csrf
                        <input type="hidden" name="setup_fingerprint" value="{{ $setupFingerprint }}">
                        <div class="form-group">
                            <label for="setup-code">Authenticator code</label>
                            <input class="form-control" id="setup-code" name="code" type="text"
                                   inputmode="numeric" autocomplete="one-time-code" maxlength="6" required>
                        </div>
                        <button class="btn btn-primary" type="submit">Confirm and enable</button>
                    </form>
                    <p class="help-block">Setup is prompted once per sign-in. You can continue using the app this session and finish setup later from System Log.</p>
                    <a class="btn btn-default" href="{{ route('user.dashboard') }}">Continue to dashboard</a>
                </div>
            </div>
        @else
            <div class="box box-success">
                <div class="box-header with-border"><h3 class="box-title">Two-factor authentication is enabled</h3></div>
                <div class="box-body">
                    <p>Authenticator codes are required at sign-in. {{ $recoveryCodeCount }} unused recovery code(s) remain.</p>
                    @if ($recoveryCodes)
                        <div class="alert alert-warning">
                            <strong>Save these recovery codes now.</strong> Each code works once; they cannot be viewed again.
                            <p><code>{{ implode(' ', $recoveryCodes) }}</code></p>
                        </div>
                    @endif
                    <div class="row">
                        <div class="col-md-6">
                            <h4>Replace recovery codes</h4>
                            <form method="POST" action="{{ route('two_factor.recovery.rotate') }}">
                                @csrf
                                <div class="form-group">
                                    <label for="rotate-password">Current password</label>
                                    <input class="form-control" id="rotate-password" name="password" type="password" required>
                                </div>
                                <div class="form-group">
                                    <label for="rotate-code">Authenticator or recovery code</label>
                                    <input class="form-control" id="rotate-code" name="code" type="text" maxlength="32" required>
                                </div>
                                <button class="btn btn-default" type="submit">Generate new recovery codes</button>
                            </form>
                        </div>
                        <div class="col-md-6">
                            <h4>Disable two-factor authentication</h4>
                            <form method="POST" action="{{ route('two_factor.disable') }}">
                                @csrf
                                <div class="form-group">
                                    <label for="disable-password">Current password</label>
                                    <input class="form-control" id="disable-password" name="password" type="password" required>
                                </div>
                                <div class="form-group">
                                    <label for="disable-code">Authenticator or recovery code</label>
                                    <input class="form-control" id="disable-code" name="code" type="text" maxlength="32" required>
                                </div>
                                <button class="btn btn-danger" type="submit"
                                        onclick="return confirm('Disable two-factor authentication?')">
                                    Disable two-factor authentication
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </section>
@endsection
