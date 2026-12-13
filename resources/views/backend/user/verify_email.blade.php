@extends('backend.layouts.master')

@section('pageTitle') Verify your email @endsection

@section('pageContent')
    <section class="content-header">
        <h1>Verify your email address</h1>
    </section>
    <section class="content">
        <div class="box box-info">
            <div class="box-body">
                <p>Please verify your email address before continuing. A verification link has been sent to your inbox.</p>
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">Resend verification email</button>
                </form>
                <p class="help-block">Email delivery is queued. If local mail delivery is not configured, check the queue worker and SMTP settings.</p>
            </div>
        </div>
    </section>
@endsection
