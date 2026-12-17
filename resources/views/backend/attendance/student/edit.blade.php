@extends('backend.layouts.master')

@section('pageTitle') Edit Student Attendance @endsection

@section('pageContent')
    <section class="content-header">
        <h1>
            Student Attendance
            <small>Bulk Edit</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{URL::route('user.dashboard')}}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
            <li><i class="fa icon-attendance"></i> Attendance</li>
            <li><a href="{{URL::route('student_attendance.index')}}"><i class="fa icon-student"></i> Student</a></li>
            <li class="active">Edit</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="box box-info">
                    <div class="box-header with-border">
                        <h3 class="box-title">Select Class, Section &amp; Date</h3>
                        <a href="{{ URL::route('student_attendance.index', ['class' => $class_id, 'section' => $section_id, 'attendance_date' => $attendance_date, 'academic_year' => $acYear]) }}" class="btn btn-default btn-sm pull-right">Back to List</a>
                    </div>
                    <div class="box-body">
                        <form method="GET" action="{{ URL::route('student_attendance.edit') }}" class="row">
                            @if(AppHelper::getInstituteCategory() == 'college')
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Academic Year</label>
                                        {!! Form::select('academic_year', $academic_years, $acYear, ['class' => 'form-control select2', 'required' => true]) !!}
                                    </div>
                                </div>
                            @else
                                <input type="hidden" name="academic_year" value="{{ $acYear }}">
                            @endif
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Class</label>
                                    {!! Form::select('class', $classes, $class_id, ['placeholder' => 'Pick a class...', 'class' => 'form-control select2', 'id' => 'editClassSelect', 'required' => true]) !!}
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Section</label>
                                    {!! Form::select('section', $sections, $section_id, ['placeholder' => 'Pick a section...', 'class' => 'form-control select2', 'id' => 'editSectionSelect', 'required' => true]) !!}
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Date</label>
                                    <input type="text" readonly class="form-control date_picker" name="attendance_date" value="{{ $attendance_date }}" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>&nbsp;</label><br>
                                    <button type="submit" class="btn btn-info"><i class="fa fa-search"></i> Load Sheet</button>
                                </div>
                            </div>
                        </form>

                        @if($attendances->isNotEmpty())
                            <hr>
                            <div class="well text-center" style="padding: 8px; margin-bottom: 14px;">
                                <strong>Editing Attendance for {{ $attendance_date }}</strong> &mdash; {{ $class_name }} / Section {{ $section_name }}
                                <div class="pull-right">
                                    <button type="button" class="btn btn-success btn-xs" id="markAllPresentBtn">Mark All Present</button>
                                    <button type="button" class="btn btn-danger btn-xs" id="markAllAbsentBtn">Mark All Absent</button>
                                </div>
                            </div>

                            <form action="{{ URL::route('student_attendance.update') }}" method="POST">
                                @csrf
                                <input type="hidden" name="academic_year" value="{{ $acYear }}">
                                <input type="hidden" name="class_id" value="{{ $class_id }}">
                                <input type="hidden" name="section_id" value="{{ $section_id }}">
                                <input type="hidden" name="attendance_date" value="{{ $attendance_date }}">

                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th width="6%">#</th>
                                                <th width="44%">Student Name [Regi. No.]</th>
                                                <th width="15%">Roll No.</th>
                                                <th width="35%">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($attendances as $reg)
                                                @php
                                                    $att = $reg->attendanceSingleDay;
                                                    $isPresent = $att && (string) $att->getOriginal('present') === '1';
                                                @endphp
                                                @if($att)
                                                    <tr>
                                                        <td>{{ $loop->iteration }}</td>
                                                        <td>
                                                            <strong>{{ optional($reg->student)->name }}</strong> [{{ $reg->regi_no }}]
                                                            <input type="hidden" name="attendanceIds[]" value="{{ $att->id }}">
                                                        </td>
                                                        <td>{{ $reg->roll_no }}</td>
                                                        <td>
                                                            <select name="status[{{ $att->id }}]" class="form-control attendance-status-select" style="max-width: 180px;">
                                                                <option value="1" {{ $isPresent ? 'selected' : '' }}>Present</option>
                                                                <option value="0" {{ !$isPresent ? 'selected' : '' }}>Absent</option>
                                                            </select>
                                                        </td>
                                                    </tr>
                                                @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <button type="submit" class="btn btn-primary pull-right"><i class="fa fa-save"></i> Save Changes</button>
                            </form>
                        @elseif($class_id && $section_id)
                            <div class="callout callout-warning">
                                No attendance records found for {{ $attendance_date }}. Use <strong>Add New</strong> to take attendance first.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('extraScript')
    <script type="text/javascript">
        window.section_list_url = '{{ URL::Route("academic.section") }}';
        $(document).ready(function () {
            Generic.initCommonPageJS();
            $('#editClassSelect').on('change', function () {
                var classId = $(this).val();
                if (!classId) {
                    $('#editSectionSelect').html('<option value="">Pick a section...</option>');
                    return;
                }
                axios.get(window.section_list_url + '?class=' + classId).then(function (response) {
                    var options = '<option value="">Pick a section...</option>';
                    $.each(response.data, function (idx, item) {
                        options += '<option value="' + item.id + '">' + item.text + '</option>';
                    });
                    $('#editSectionSelect').html(options).trigger('change');
                });
            });
            $('#markAllPresentBtn').on('click', function () {
                $('.attendance-status-select').val('1');
            });
            $('#markAllAbsentBtn').on('click', function () {
                $('.attendance-status-select').val('0');
            });
        });
    </script>
@endsection
