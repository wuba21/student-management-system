@extends('backend.layouts.front_master')

@section('pageTitle') New Grade 9 Application @endsection
@section('bodyCssClass') login-page @endsection

@section('pageContent')
    <div class="login-box" style="width: 620px; max-width: 95%;">
        <div class="login-logo"><a href="{{ route('admissions.index') }}">New Grade 9 Application</a></div>
        <div class="login-box-body">
            <p class="login-box-msg">Academic year: {{ $academicYear->title }}. Applications require Registrar verification.</p>
            <form method="post" action="{{ route('admissions.grade9_submit') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-group">
                    <label>Student name</label>
                    <input class="form-control" name="name" value="{{ old('name') }}" required maxlength="255">
                    <span class="text-danger">{{ $errors->first('name') }}</span>
                </div>
                <div class="form-group">
                    <label>Date of birth</label>
                    <input class="form-control" type="date" name="dob" value="{{ old('dob') }}" required>
                    <span class="text-danger">{{ $errors->first('dob') }}</span>
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select class="form-control" name="gender" required>
                        <option value="">Select</option>
                        <option value="1" {{ old('gender') == 1 ? 'selected' : '' }}>Male</option>
                        <option value="2" {{ old('gender') == 2 ? 'selected' : '' }}>Female</option>
                    </select>
                    <span class="text-danger">{{ $errors->first('gender') }}</span>
                </div>
                <div class="form-group">
                    <label>Nationality</label>
                    <input class="form-control" name="nationality" value="{{ old('nationality', 'Bangladeshi') }}" required maxlength="50">
                    <span class="text-danger">{{ $errors->first('nationality') }}</span>
                </div>
                <div class="form-group">
                    <label>Email (optional)</label>
                    <input class="form-control" type="email" name="email" value="{{ old('email') }}" maxlength="100">
                    <span class="text-danger">{{ $errors->first('email') }}</span>
                </div>
                <div class="form-group">
                    <label>Phone (optional)</label>
                    <input class="form-control" name="phone_no" value="{{ old('phone_no') }}" maxlength="15">
                    <span class="text-danger">{{ $errors->first('phone_no') }}</span>
                </div>
                <div class="form-group">
                    <label>Permanent address</label>
                    <textarea class="form-control" name="permanent_address" required maxlength="500">{{ old('permanent_address') }}</textarea>
                    <span class="text-danger">{{ $errors->first('permanent_address') }}</span>
                </div>
                <div class="form-group">
                    <label>Grade 8 Ministry exam registration number</label>
                    <input class="form-control" name="ministry_exam_registration_no" value="{{ old('ministry_exam_registration_no') }}" maxlength="64">
                    <span class="text-danger">{{ $errors->first('ministry_exam_registration_no') }}</span>
                </div>
                <div class="form-group">
                    <label>Or upload Grade 8 pass certificate (PDF/JPG/PNG, max 10 MB)</label>
                    <input class="form-control" type="file" name="grade8_certificate" accept=".pdf,.jpg,.jpeg,.png">
                    <span class="text-danger">{{ $errors->first('grade8_certificate') }}</span>
                </div>
                <button class="btn btn-primary btn-block" type="submit">Submit Grade 9 application</button>
            </form>
            <p class="text-center" style="margin-top: 15px;"><a href="{{ route('admissions.index') }}">Back to application types</a></p>
        </div>
    </div>
@endsection
