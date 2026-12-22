@extends('backend.layouts.front_master')

@section('pageTitle') Online Admissions @endsection
@section('bodyCssClass') public_marksheet_form_body_color @endsection

@section('pageContent')
<div class="container" style="padding: 25px 15px 40px;">
    <div class="row">
        <div class="col-md-10 col-md-offset-1">
            <div class="box box-primary" style="border-top: 4px solid #1f4e78; box-shadow: 0 4px 16px rgba(0,0,0,0.08);">
                <div class="box-header with-border" style="padding: 20px 25px; background: linear-gradient(135deg, #163a59 0%, #245f91 100%); color: #fff;">
                    <div class="row">
                        <div class="col-sm-8">
                            <div style="display:flex; align-items:center; gap:14px;">
                                <img src="{{ AppHelper::instituteAsset('logo_small', 'images/logo-xs.png', $appSettings) }}" alt="Logo" style="height:52px; width:auto; background:#fff; padding:4px; border-radius:4px;">
                                <div>
                                    <h3 style="margin:0; font-weight:700; color:#fff;">
                                        {{ $appSettings['institute_settings']['name'] ?? config('app.name') }}
                                    </h3>
                                    <p style="margin:4px 0 0; opacity:0.9;">
                                        @lang('backend.online_admissions_portal')
                                        @if($currentAcademicYear)
                                            &mdash; <strong>{{ $currentAcademicYear->title }}</strong>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4 text-right" style="padding-top:8px;">
                            <a href="{{ url('/') }}" class="btn btn-default btn-sm"><i class="fa fa-home"></i> Home</a>
                            <a href="{{ route('login') }}" class="btn btn-warning btn-sm"><i class="fa fa-sign-in"></i> @lang('backend.sign_in')</a>
                        </div>
                    </div>
                </div>

                <div class="box-body" style="padding: 25px;">
                    @if (Session::has('success'))
                        <div class="alert alert-success alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                            <i class="fa fa-check-circle"></i> {{ Session::get('success') }}
                        </div>
                    @endif
                    @if (Session::has('error') || (isset($errors) && $errors->any()))
                        <div class="alert alert-danger alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                            <i class="fa fa-ban"></i>
                            {{ Session::get('error') ?? 'Please review the highlighted fields and try again.' }}
                            @if (isset($errors) && ($errors->has('academic_year') || $errors->has('duplicate')))
                                <div style="margin-top:6px;">
                                    {{ $errors->first('academic_year') ?: $errors->first('duplicate') }}
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($admissionClosedReason)
                        <div class="alert alert-warning" style="font-size:15px;">
                            <i class="fa fa-lock"></i> <strong>Admissions Closed:</strong> {{ $admissionClosedReason }}
                        </div>
                    @else
                    <div class="callout callout-info" style="margin-bottom:20px;">
                        <h4 style="margin-top:0;"><i class="fa fa-graduation-cap"></i> @lang('backend.admissions_instructions_title')</h4>
                        <p style="margin-bottom:4px;">
                            <strong>Grade 9 New Applicants:</strong> Provide your Grade 8 Ministry Exam Registration Number or upload a scanned PDF/Image of your Grade 8 Pass Certificate.
                        </p>
                        <p style="margin-bottom:0;">
                            <strong>Transfer Applicants (Grades 9–12):</strong> Upload your valid Transfer Clearance Certificate issued within the last {{ config('admissions.transfer_certificate_validity_days', 60) }} days.
                            <strong>Continuing Students:</strong> <a href="{{ route('login') }}">Sign in</a> to submit your next-grade continuation request.
                        </p>
                    </div>

                    <ul class="nav nav-tabs" role="tablist" style="margin-bottom:20px;">
                        <li role="presentation" class="{{ $activeTab === 'grade9' ? 'active' : '' }}">
                            <a href="#tab-grade9" aria-controls="tab-grade9" role="tab" data-toggle="tab">
                                <i class="fa fa-user-plus"></i> Grade 9 New Admission
                            </a>
                        </li>
                        <li role="presentation" class="{{ $activeTab === 'transfer' ? 'active' : '' }}">
                            <a href="#tab-transfer" aria-controls="tab-transfer" role="tab" data-toggle="tab">
                                <i class="fa fa-exchange"></i> Transfer Admission (Grades 9–12)
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{-- Grade 9 New Admission --}}
                        <div role="tabpanel" class="tab-pane {{ $activeTab === 'grade9' ? 'active' : '' }}" id="tab-grade9">
                            <form novalidate class="validate-form" method="post" action="{{ route('admissions.grade9_store') }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="application_tab" value="grade9">

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group {{ $errors->has('name') && old('application_tab') === 'grade9' ? 'has-error' : '' }}">
                                            <label>Full Name <span class="text-danger">*</span></label>
                                            <input type="text" name="name" class="form-control" value="{{ old('application_tab') === 'grade9' ? old('name') : '' }}" placeholder="Student full name (including grandfather)" required maxlength="255">
                                            @if($errors->has('name') && old('application_tab') === 'grade9')
                                                <span class="help-block">{{ $errors->first('name') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group {{ $errors->has('dob') && old('application_tab') === 'grade9' ? 'has-error' : '' }}">
                                            <label>Date of Birth <span class="text-danger">*</span></label>
                                            <input type="date" name="dob" class="form-control" value="{{ old('application_tab') === 'grade9' ? old('dob') : '' }}" required>
                                            @if($errors->has('dob') && old('application_tab') === 'grade9')
                                                <span class="help-block">{{ $errors->first('dob') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group {{ $errors->has('gender') && old('application_tab') === 'grade9' ? 'has-error' : '' }}">
                                            <label>Gender <span class="text-danger">*</span></label>
                                            <select name="gender" class="form-control" required>
                                                <option value="">Select gender...</option>
                                                <option value="Male" {{ old('application_tab') === 'grade9' && old('gender') === 'Male' ? 'selected' : '' }}>Male</option>
                                                <option value="Female" {{ old('application_tab') === 'grade9' && old('gender') === 'Female' ? 'selected' : '' }}>Female</option>
                                            </select>
                                            @if($errors->has('gender') && old('application_tab') === 'grade9')
                                                <span class="help-block">{{ $errors->first('gender') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group {{ $errors->has('nationality') && old('application_tab') === 'grade9' ? 'has-error' : '' }}">
                                            <label>Nationality <span class="text-danger">*</span></label>
                                            <input type="text" name="nationality" class="form-control" value="{{ old('application_tab') === 'grade9' ? old('nationality', 'Ethiopian') : 'Ethiopian' }}" required maxlength="100">
                                            @if($errors->has('nationality') && old('application_tab') === 'grade9')
                                                <span class="help-block">{{ $errors->first('nationality') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group {{ $errors->has('phone_no') && old('application_tab') === 'grade9' ? 'has-error' : '' }}">
                                            <label>Phone Number</label>
                                            <input type="text" name="phone_no" class="form-control" value="{{ old('application_tab') === 'grade9' ? old('phone_no') : '' }}" placeholder="+251 9..." maxlength="30">
                                            @if($errors->has('phone_no') && old('application_tab') === 'grade9')
                                                <span class="help-block">{{ $errors->first('phone_no') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group {{ $errors->has('email') && old('application_tab') === 'grade9' ? 'has-error' : '' }}">
                                            <label>Email Address</label>
                                            <input type="email" name="email" class="form-control" value="{{ old('application_tab') === 'grade9' ? old('email') : '' }}" placeholder="student@example.com" maxlength="255">
                                            @if($errors->has('email') && old('application_tab') === 'grade9')
                                                <span class="help-block">{{ $errors->first('email') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group {{ $errors->has('permanent_address') && old('application_tab') === 'grade9' ? 'has-error' : '' }}">
                                            <label>Permanent Address (Region / Zone / Woreda / Kebele) <span class="text-danger">*</span></label>
                                            <input type="text" name="permanent_address" class="form-control" value="{{ old('application_tab') === 'grade9' ? old('permanent_address') : '' }}" required maxlength="500">
                                            @if($errors->has('permanent_address') && old('application_tab') === 'grade9')
                                                <span class="help-block">{{ $errors->first('permanent_address') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group {{ $errors->has('ministry_exam_registration_no') ? 'has-error' : '' }}">
                                            <label>Grade 8 Ministry Exam Registration No.</label>
                                            <input type="text" name="ministry_exam_registration_no" class="form-control" value="{{ old('ministry_exam_registration_no') }}" placeholder="e.g., ETH-G8-2019-12345" maxlength="100">
                                            @if($errors->has('ministry_exam_registration_no'))
                                                <span class="help-block">{{ $errors->first('ministry_exam_registration_no') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group {{ $errors->has('grade8_certificate') ? 'has-error' : '' }}">
                                            <label>Grade 8 Pass Certificate (PDF / JPG / PNG, max 5MB)</label>
                                            <input type="file" name="grade8_certificate" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                            @if($errors->has('grade8_certificate'))
                                                <span class="help-block">{{ $errors->first('grade8_certificate') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary btn-lg" {{ $admissionClosedReason ? 'disabled' : '' }}>
                                    <i class="fa fa-paper-plane"></i> Submit Grade 9 Application
                                </button>
                            </form>
                        </div>

                        {{-- Transfer Admission --}}
                        <div role="tabpanel" class="tab-pane {{ $activeTab === 'transfer' ? 'active' : '' }}" id="tab-transfer">
                            <form novalidate class="validate-form" method="post" action="{{ route('admissions.transfer_store') }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="application_tab" value="transfer">

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group {{ $errors->has('name') && old('application_tab') === 'transfer' ? 'has-error' : '' }}">
                                            <label>Full Name <span class="text-danger">*</span></label>
                                            <input type="text" name="name" class="form-control" value="{{ old('application_tab') === 'transfer' ? old('name') : '' }}" required maxlength="255">
                                            @if($errors->has('name') && old('application_tab') === 'transfer')
                                                <span class="help-block">{{ $errors->first('name') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group {{ $errors->has('dob') && old('application_tab') === 'transfer' ? 'has-error' : '' }}">
                                            <label>Date of Birth <span class="text-danger">*</span></label>
                                            <input type="date" name="dob" class="form-control" value="{{ old('application_tab') === 'transfer' ? old('dob') : '' }}" required>
                                            @if($errors->has('dob') && old('application_tab') === 'transfer')
                                                <span class="help-block">{{ $errors->first('dob') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group {{ $errors->has('gender') && old('application_tab') === 'transfer' ? 'has-error' : '' }}">
                                            <label>Gender <span class="text-danger">*</span></label>
                                            <select name="gender" class="form-control" required>
                                                <option value="">Select gender...</option>
                                                <option value="Male" {{ old('application_tab') === 'transfer' && old('gender') === 'Male' ? 'selected' : '' }}>Male</option>
                                                <option value="Female" {{ old('application_tab') === 'transfer' && old('gender') === 'Female' ? 'selected' : '' }}>Female</option>
                                            </select>
                                            @if($errors->has('gender') && old('application_tab') === 'transfer')
                                                <span class="help-block">{{ $errors->first('gender') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group {{ $errors->has('nationality') && old('application_tab') === 'transfer' ? 'has-error' : '' }}">
                                            <label>Nationality <span class="text-danger">*</span></label>
                                            <input type="text" name="nationality" class="form-control" value="{{ old('application_tab') === 'transfer' ? old('nationality', 'Ethiopian') : 'Ethiopian' }}" required maxlength="100">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group {{ $errors->has('phone_no') && old('application_tab') === 'transfer' ? 'has-error' : '' }}">
                                            <label>Phone Number</label>
                                            <input type="text" name="phone_no" class="form-control" value="{{ old('application_tab') === 'transfer' ? old('phone_no') : '' }}" placeholder="+251 9..." maxlength="30">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group {{ $errors->has('email') && old('application_tab') === 'transfer' ? 'has-error' : '' }}">
                                            <label>Email Address</label>
                                            <input type="email" name="email" class="form-control" value="{{ old('application_tab') === 'transfer' ? old('email') : '' }}" maxlength="255">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group {{ $errors->has('permanent_address') && old('application_tab') === 'transfer' ? 'has-error' : '' }}">
                                            <label>Permanent Address <span class="text-danger">*</span></label>
                                            <input type="text" name="permanent_address" class="form-control" value="{{ old('application_tab') === 'transfer' ? old('permanent_address') : '' }}" required maxlength="500">
                                            @if($errors->has('permanent_address') && old('application_tab') === 'transfer')
                                                <span class="help-block">{{ $errors->first('permanent_address') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-5">
                                        <div class="form-group {{ $errors->has('previous_school') ? 'has-error' : '' }}">
                                            <label>Previous School Name <span class="text-danger">*</span></label>
                                            <input type="text" name="previous_school" class="form-control" value="{{ old('previous_school') }}" required maxlength="255">
                                            @if($errors->has('previous_school'))
                                                <span class="help-block">{{ $errors->first('previous_school') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group {{ $errors->has('target_grade') ? 'has-error' : '' }}">
                                            <label>Applying for Grade <span class="text-danger">*</span></label>
                                            <select name="target_grade" class="form-control" required>
                                                <option value="">Select Grade...</option>
                                                @foreach([9, 10, 11, 12] as $grade)
                                                    <option value="{{ $grade }}" {{ (int) old('target_grade') === $grade ? 'selected' : '' }}>Grade {{ $grade }}</option>
                                                @endforeach
                                            </select>
                                            @if($errors->has('target_grade'))
                                                <span class="help-block">{{ $errors->first('target_grade') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group {{ $errors->has('previous_academic_year_id') ? 'has-error' : '' }}">
                                            <label>Previous Academic Year Completed <span class="text-danger">*</span></label>
                                            <select name="previous_academic_year_id" class="form-control" required>
                                                <option value="">Select academic year...</option>
                                                @foreach($academicYears as $year)
                                                    <option value="{{ $year->id }}" {{ (int) old('previous_academic_year_id') === (int) $year->id ? 'selected' : '' }}>{{ $year->title }}</option>
                                                @endforeach
                                            </select>
                                            @if($errors->has('previous_academic_year_id'))
                                                <span class="help-block">{{ $errors->first('previous_academic_year_id') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group {{ $errors->has('certificate_issue_date') ? 'has-error' : '' }}">
                                            <label>Transfer Certificate Issue Date <span class="text-danger">*</span></label>
                                            <input type="date" name="certificate_issue_date" class="form-control" value="{{ old('certificate_issue_date') }}" required>
                                            @if($errors->has('certificate_issue_date'))
                                                <span class="help-block">{{ $errors->first('certificate_issue_date') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="form-group {{ $errors->has('transfer_document') ? 'has-error' : '' }}">
                                            <label>Transfer Certificate / Clearance Document (PDF / JPG / PNG, max 5MB) <span class="text-danger">*</span></label>
                                            <input type="file" name="transfer_document" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                                            @if($errors->has('transfer_document'))
                                                <span class="help-block">{{ $errors->first('transfer_document') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-success btn-lg" {{ $admissionClosedReason ? 'disabled' : '' }}>
                                    <i class="fa fa-paper-plane"></i> Submit Transfer Application
                                </button>
                            </form>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
