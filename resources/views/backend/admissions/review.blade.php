@extends('backend.layouts.master')

@section('pageTitle') Admission Applications @endsection

@section('pageContent')
    <section class="content-header">
        <h1>Admission Applications</h1>
    </section>
    <section class="content">
        @if (Session::has('success'))
            <div class="alert alert-success">{{ Session::get('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        @php
            $windowStatus = $admissionWindowStatus ?? 'CLOSED';
        @endphp
        <div class="box {{ $windowStatus === 'OPEN' ? 'box-success' : ($windowStatus === 'SCHEDULED' ? 'box-info' : 'box-warning') }}">
            <div class="box-header with-border">
                <h3 class="box-title">
                    <i class="fa fa-calendar"></i> Online Admissions Schedule:
                    @if($windowStatus === 'OPEN')
                        <span class="label label-success">OPEN NOW</span>
                    @elseif($windowStatus === 'SCHEDULED')
                        <span class="label label-info">SCHEDULED</span>
                    @else
                        <span class="label label-danger">CLOSED</span>
                    @endif
                </h3>
            </div>
            <div class="box-body">
                <form novalidate class="validate-form form-inline" method="post" action="{{ route('admissions.toggle') }}">
                    @csrf
                    <div class="form-group" style="margin-right:10px;">
                        <label for="admission_start_date">From Date <span class="text-danger">*</span></label>
                        <input id="admission_start_date" type="date" name="start_date" class="form-control input-sm" value="{{ old('start_date', $admissionStartDate ?? '') }}" required>
                    </div>
                    <div class="form-group" style="margin-right:10px;">
                        <label for="admission_end_date">To Date <span class="text-danger">*</span></label>
                        <input id="admission_end_date" type="date" name="end_date" class="form-control input-sm" value="{{ old('end_date', $admissionEndDate ?? '') }}" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa fa-save"></i> Save Registration Window
                    </button>
                    @if(!empty($admissionStartDate) || !empty($admissionEndDate))
                        <button type="submit" name="action" value="clear" class="btn btn-default btn-sm" formnovalidate onclick="return confirm('Clear the registration dates and close online admissions immediately?');">
                            <i class="fa fa-times"></i> Clear / Close
                        </button>
                    @endif
                </form>
                <p class="help-block" style="margin:8px 0 0;">
                    @if($windowStatus === 'OPEN')
                        Accepting applications from <strong>{{ \App\Http\Helpers\CalendarHelper::formatDual($admissionStartDate) }}</strong> to <strong>{{ \App\Http\Helpers\CalendarHelper::formatDual($admissionEndDate) }}</strong>.
                    @elseif($windowStatus === 'SCHEDULED')
                        Scheduled to open from <strong>{{ \App\Http\Helpers\CalendarHelper::formatDual($admissionStartDate) }}</strong> to <strong>{{ \App\Http\Helpers\CalendarHelper::formatDual($admissionEndDate) }}</strong>.
                    @elseif(!empty($admissionStartDate) && !empty($admissionEndDate))
                        Previous window (<strong>{{ \App\Http\Helpers\CalendarHelper::formatDual($admissionStartDate) }}</strong> &ndash; <strong>{{ \App\Http\Helpers\CalendarHelper::formatDual($admissionEndDate) }}</strong>) has ended. Set new dates to reopen.
                    @else
                        No registration window is set. Set a start and end date to automatically open and close online admissions.
                    @endif
                </p>
            </div>
        </div>

        @forelse($applications as $application)
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">
                        {{ $application->entry_type }} — Grade {{ $application->target_grade }}
                        <small>{{ $application->academicYear->title }}</small>
                    </h3>
                </div>
                <div class="box-body">
                    <p><strong>Name:</strong> {{ $application->name }}</p>
                    <p><strong>Date of birth:</strong> {{ $application->dob }}</p>
                    <p><strong>Status:</strong> {{ str_replace('_', ' ', $application->status) }}</p>
                    @if($application->student)
                        <p><strong>Existing student ID:</strong> {{ $application->student->student_code }}</p>
                    @endif
                    @if($application->ministry_exam_registration_no)
                        <p><strong>Ministry exam number:</strong> {{ $application->ministry_exam_registration_no }}</p>
                    @endif
                    @if($application->previous_school)
                        <p><strong>Previous school:</strong> {{ $application->previous_school }}</p>
                    @endif
                    @if($application->transfer_document_path || $application->grade8_certificate_path)
                        <p><a href="{{ route('admissions.review_document', $application->id) }}">Download submitted evidence</a></p>
                    @endif
                    @if($application->is_readmission_case)
                        <div class="callout callout-warning">
                            <strong>Special readmission request</strong>
                            <p>{{ $application->readmission_reason }}</p>
                        </div>
                    @endif

                    <form novalidate class="validate-form" method="post" action="{{ route('admissions.review_decision', $application->id) }}">
                        @csrf
                        <input type="hidden" name="decision" value="approve">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Class (must match Grade {{ $application->target_grade }})</label>
                                    <select id="class-{{ $application->id }}" class="form-control" name="class_id" required>
                                        <option value="">Select class</option>
                                        @foreach($classes as $class)
                                            @if((int) $class->numeric_value === (int) $application->target_grade)
                                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Section</label>
                                    <select id="section-{{ $application->id }}" class="form-control" name="section_id" required>
                                        <option value="">Select section</option>
                                        @foreach($sections as $section)
                                            <option value="{{ $section->id }}" data-class-id="{{ $section->class_id }}">{{ $section->name }} ({{ $section->class ? $section->class->name : $section->class_id }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Roll number (optional)</label>
                                    <input class="form-control" type="number" min="1" name="roll_no">
                                </div>
                            </div>
                        </div>
                        <div class="form-group" style="margin-top: 10px;">
                            <label>Review note</label>
                            <textarea class="form-control" name="review_note" maxlength="2000"></textarea>
                        </div>
                        <button class="btn btn-success" type="submit">Approve and enroll</button>
                    </form>
                    <hr>
                    <form novalidate class="validate-form" method="post" action="{{ route('admissions.review_decision', $application->id) }}">
                        @csrf
                        <input type="hidden" name="decision" value="reject">
                        <div class="form-group">
                            <label>Reason for rejection</label>
                            <textarea class="form-control" name="review_note" required maxlength="2000"></textarea>
                        </div>
                        <button class="btn btn-danger" type="submit">Reject application</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="box"><div class="box-body">No pending admission applications.</div></div>
        @endforelse
        {{ $applications->links() }}
    </section>
@endsection

@section('extraScript')
    <script>
        $(document).ready(function () {
            Generic.initCommonPageJS();
            $('[id^="class-"]').on('change', function () {
                var applicationId = this.id.substring(6);
                var classId = this.value;
                $('#section-' + applicationId + ' option').each(function () {
                    var optionClassId = $(this).data('class-id');
                    $(this).prop('hidden', !!optionClassId && String(optionClassId) !== String(classId));
                });
                $('#section-' + applicationId).val('');
            });
        });
    </script>
@endsection
