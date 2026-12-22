@extends('backend.layouts.master')

@section('pageTitle') Student Continuation Application @endsection

@section('pageContent')
<section class="content-header">
    <h1>
        @lang('backend.continuation_application')
        <small>@lang('backend.online_admissions_portal')</small>
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('user.dashboard') }}"><i class="fa fa-dashboard"></i> @lang('backend.dashboard')</a></li>
        <li class="active">@lang('backend.continuation_application')</li>
    </ol>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-graduation-cap"></i> Apply for Next Grade / Readmission</h3>
                    @if($currentAcademicYear)
                        <span class="label label-info pull-right">{{ $currentAcademicYear->title }}</span>
                    @endif
                </div>
                <div class="box-body">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul style="margin:0; padding-left:18px;">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if($admissionClosedReason)
                        <div class="alert alert-warning">
                            <i class="fa fa-info-circle"></i> {{ $admissionClosedReason }}
                        </div>
                    @elseif(!$student)
                        <div class="alert alert-warning">
                            <i class="fa fa-exclamation-triangle"></i> This account is not linked to a student profile. Please contact the Registrar.
                        </div>
                    @elseif($currentRegistration)
                        <div class="alert alert-success">
                            <i class="fa fa-check-circle"></i>
                            You are already enrolled for <strong>{{ $currentAcademicYear->title }}</strong>
                            in <strong>{{ optional($currentRegistration->class)->name }}</strong>
                            (Section {{ optional($currentRegistration->section)->name }}, Reg No: {{ $currentRegistration->regi_no }}).
                        </div>
                    @elseif($existingApplication)
                        <div class="alert alert-info">
                            <i class="fa fa-clock-o"></i>
                            Your application <strong>#{{ $existingApplication->id }}</strong> for <strong>Grade {{ $existingApplication->target_grade }}</strong>
                            is already submitted. Current Status: <strong>{{ $existingApplication->status }}</strong>.
                            @if($existingApplication->review_note)
                                <br><strong>Registrar Note:</strong> {{ $existingApplication->review_note }}
                            @endif
                        </div>
                    @else
                        @if($latestRegistration)
                            <div class="well well-sm">
                                <strong>Student:</strong> {{ $student->name }} &nbsp;|&nbsp;
                                <strong>Last Enrollment:</strong> {{ optional($latestRegistration->class)->name }}
                                ({{ optional($latestRegistration->academicYear)->title }})
                            </div>
                        @endif

                        <form novalidate class="validate-form" method="post" action="{{ route('admissions.continue_store') }}">
                            @csrf
                            <div class="form-group {{ isset($errors) && $errors->has('target_grade') ? 'has-error' : '' }}">
                                <label>Applying for Grade <span class="text-danger">*</span></label>
                                <select name="target_grade" class="form-control" required>
                                    @foreach([9, 10, 11, 12] as $grade)
                                        <option value="{{ $grade }}" {{ (int) old('target_grade', $defaultTargetGrade ?? 10) === $grade ? 'selected' : '' }}>
                                            Grade {{ $grade }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="request_readmission" value="1" {{ old('request_readmission') ? 'checked' : '' }} id="requestReadmissionCheckbox">
                                        I skipped the immediately preceding academic year and am requesting formal <strong>Readmission</strong>.
                                    </label>
                                </div>
                            </div>

                            <div class="form-group {{ $errors->has('readmission_reason') ? 'has-error' : '' }}" id="readmissionReasonGroup">
                                <label>Reason / Supporting Note (required if requesting readmission)</label>
                                <textarea name="readmission_reason" rows="3" class="form-control" maxlength="2000" placeholder="Optional for normal promotion/continuation; required if returning after an absence.">{{ old('readmission_reason') }}</textarea>
                                @if($errors->has('readmission_reason'))
                                    <span class="help-block">{{ $errors->first('readmission_reason') }}</span>
                                @endif
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-paper-plane"></i> Submit Continuation Application
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
