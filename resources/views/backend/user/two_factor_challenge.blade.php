@extends('backend.layouts.front_master')

@section('pageTitle') Two-factor verification @endsection
@section('bodyCssClass') login-page @endsection

@section('pageContent')
    <div class="login-box">
        <div class="login-logo">
            <a href="/">{{ config('app.name') }}</a>
        </div>
        <div class="login-box-body">
            <p class="login-box-msg">Enter the 6-digit code from your authenticator app or one of your recovery codes.</p>
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('two_factor.challenge.verify') }}">
                @csrf
                <div class="form-group">
                    <label for="code">Verification code</label>
                    <input class="form-control" id="code" name="code" type="text"
                           inputmode="numeric" autocomplete="one-time-code" maxlength="32"
                           required autofocus>
                </div>
                <button class="btn btn-primary btn-block" type="submit">Verify and sign in</button>
            </form>
        </div>
    </div>
@endsection
