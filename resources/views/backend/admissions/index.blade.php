@extends('backend.layouts.front_master')

@section('pageTitle') Student Admissions @endsection
@section('bodyCssClass') login-page @endsection

@section('pageContent')
    <div class="login-box" style="width: 540px; max-width: 95%;">
        <div class="login-logo">
            <a href="{{ route('login') }}">Student Admissions</a>
        </div>
        <div class="login-box-body">
            @if (Session::has('success') || Session::has('error') || Session::has('warning'))
                <div class="alert @if (Session::has('success')) alert-success @elseif(Session::has('error')) alert-danger @else alert-warning @endif">
                    {{ Session::get('success') ?: (Session::get('error') ?: Session::get('warning')) }}
                </div>
            @endif
            <p class="login-box-msg">Choose the application that matches your situation.</p>
            <div class="list-group">
                <a class="list-group-item" href="{{ route('admissions.grade9_form') }}">
                    <strong>New Grade 9 student</strong>
                    <div>Apply with an official Grade 8 Ministry exam number or pass certificate.</div>
                </a>
                <a class="list-group-item" href="{{ auth()->check() ? route('admissions.continuing_form') : route('login') }}">
                    <strong>Continuing student</strong>
                    <div>{{ auth()->check() ? 'Use your existing student account to request the next grade.' : 'Sign in with your existing student account to request the next grade.' }}</div>
                </a>
                <a class="list-group-item" href="{{ route('admissions.transfer_form') }}">
                    <strong>Transfer student (Grades 10–12)</strong>
                    <div>Submit a recent transcript or transfer letter for Registrar verification.</div>
                </a>
            </div>
            <p class="text-center"><a href="{{ route('login') }}">Return to sign in</a></p>
        </div>
    </div>
@endsection
