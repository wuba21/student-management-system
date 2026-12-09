@extends('backend.layouts.front_master')

@section('pageTitle') Transfer Application @endsection
@section('bodyCssClass') login-page @endsection

@section('pageContent')
    <div class="login-box" style="width: 620px; max-width: 95%;">
        <div class="login-logo"><a href="{{ route('admissions.index') }}">Transfer Student Application</a></div>
        <div class="login-box-body">
            <p class="login-box-msg">Academic year: {{ $academicYear->title }}. Grades 10–12 only; Registrar approval is required.</p>
            <form method="post" action="{{ route('admissions.transfer_submit') }}" enctype="multipart/form-data">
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
                    <label>Requested grade</label>
                    <select class="form-control" name="target_grade" required>
                        <option value="">Select grade</option>
                        @foreach([10, 11, 12] as $grade)
                            <option value="{{ $grade }}" {{ old('target_grade') == $grade ? 'selected' : '' }}>Grade {{ $grade }}</option>
                        @endforeach
                    </select>
                    <span class="text-danger">{{ $errors->first('target_grade') }}</span>
                </div>
                <div class="form-group">
                    <label>Previous school</label>
                    <input class="form-control" name="previous_school" value="{{ old('previous_school') }}" required maxlength="150">
                    <span class="text-danger">{{ $errors->first('previous_school') }}</span>
                </div>
                <div class="form-group">
                    <label>Previous academic year</label>
                    <select class="form-control" name="previous_academic_year_id" required>
                        <option value="">Select previous year</option>
                        @foreach($previousYears as $id => $title)
                            <option value="{{ $id }}" {{ old('previous_academic_year_id') == $id ? 'selected' : '' }}>{{ $title }}</option>
                        @endforeach
                    </select>
                    <span class="text-danger">{{ $errors->first('previous_academic_year_id') }}</span>
                </div>
                <div class="form-group">
                    <label>Certificate issue date</label>
                    <input class="form-control" type="date" name="certificate_issue_date" value="{{ old('certificate_issue_date') }}" required>
                    <span class="help-block">Must be within the last {{ config('admissions.transfer_certificate_validity_days', 60) }} days.</span>
                    <span class="text-danger">{{ $errors->first('certificate_issue_date') }}</span>
                </div>
                <div class="form-group">
                    <label>Transcript or transfer letter (PDF/JPG/PNG, max 10 MB)</label>
                    <input class="form-control" type="file" name="transfer_document" accept=".pdf,.jpg,.jpeg,.png" required>
                    <span class="text-danger">{{ $errors->first('transfer_document') }}</span>
                </div>
                <button class="btn btn-primary btn-block" type="submit">Submit transfer application</button>
            </form>
            <p class="text-center" style="margin-top: 15px;"><a href="{{ route('admissions.index') }}">Back to application types</a></p>
        </div>
    </div>
@endsection
