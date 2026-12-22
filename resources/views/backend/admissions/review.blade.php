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

        <div class="box {{ !empty($onlineAdmissionsOpen) ? 'box-success' : 'box-warning' }}">
            <div class="box-header with-border">
                <h3 class="box-title">
                    <i class="fa fa-globe"></i> Online Admissions Portal:
                    @if(!empty($onlineAdmissionsOpen))
                        <span class="label label-success">OPEN</span>
                    @else
                        <span class="label label-danger">CLOSED</span>
                    @endif
                </h3>
                <div class="box-tools pull-right">
                    <form method="post" action="{{ route('admissions.toggle') }}" style="display:inline;">
                        @csrf
                        <input type="hidden" name="open" value="{{ !empty($onlineAdmissionsOpen) ? 0 : 1 }}">
                        @if(!empty($onlineAdmissionsOpen))
                            <button type="submit" class="btn btn-danger btn-sm">
                                <i class="fa fa-lock"></i> Close Online Admissions
                            </button>
                        @else
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="fa fa-unlock"></i> Open Online Admissions
                            </button>
                        @endif
                    </form>
                </div>
            </div>
            <div class="box-body">
                @if(!empty($onlineAdmissionsOpen))
                    Public Grade 9, Transfer (Grades 9–12), and Continuing Student applications are currently <strong>accepting submissions</strong>. Close this when the registration period ends.
                @else
                    Online admissions are currently <strong>closed</strong>. Public applicants and continuing students cannot submit new applications until you open registration.
                @endif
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
