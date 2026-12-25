@extends('backend.layouts.master')

@section('pageTitle') Class Timetable @endsection

@section('pageContent')
<section class="content-header">
    <h1>Class Timetable <small>Weekly Period Schedule (Monday–Saturday)</small></h1>
</section>
<section class="content">
    <div class="box box-default">
        <div class="box-body">
            <form method="GET" action="{{ route('timetable.index') }}" class="form-inline">
                <label>Academic Year:</label>
                {!! Form::select('academic_year_id', ['0' => 'Select Year'] + $academicYears->toArray(), $selectedYear, ['class' => 'form-control', 'onchange' => 'this.form.submit()']) !!}
                <label>Grade:</label>
                {!! Form::select('class_id', ['0' => 'Select Grade'] + $classes->toArray(), $selectedClass, ['class' => 'form-control', 'onchange' => 'this.form.submit()']) !!}
                <label>Section:</label>
                {!! Form::select('section_id', ['0' => 'Select Section'] + $sections->toArray(), $selectedSection, ['class' => 'form-control', 'onchange' => 'this.form.submit()']) !!}
                <button type="submit" class="btn btn-primary">Load Timetable</button>
                @if($selectedYear && $selectedClass && $selectedSection)
                    @can('timetable.print')
                        <a href="{{ route('timetable.print', ['academic_year_id' => $selectedYear, 'class_id' => $selectedClass, 'section_id' => $selectedSection]) }}" target="_blank" class="btn btn-default pull-right">
                            <i class="fa fa-print"></i> Print Schedule
                        </a>
                    @endcan
                @endif
            </form>
        </div>
    </div>

    @if($selectedYear && $selectedClass && $selectedSection)
    @php
        $canManageTimetable = auth()->user() && auth()->user()->can('timetable.store');
        $canDeleteTimetable = auth()->user() && auth()->user()->can('timetable.destroy');
    @endphp
    <div class="row">
        @if($canManageTimetable)
        <div class="col-md-4">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Assign Period Slot</h3></div>
                <form novalidate class="validate-form" action="{{ route('timetable.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $selectedYear }}">
                    <input type="hidden" name="class_id" value="{{ $selectedClass }}">
                    <input type="hidden" name="section_id" value="{{ $selectedSection }}">
                    <div class="box-body">
                        <div class="form-group">
                            <label>Day of Week <span class="text-danger">*</span></label>
                            {!! Form::select('day_of_week', $days, 1, ['class' => 'form-control', 'required' => true]) !!}
                            <span class="text-danger">{{ $errors->first('day_of_week') }}</span>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Period # <span class="text-danger">*</span></label>
                                    <input type="number" min="1" max="10" name="period_number" class="form-control" value="1" required>
                                    <span class="text-danger">{{ $errors->first('period_number') }}</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Start <span class="text-danger">*</span></label>
                                    <input type="text" name="start_time" class="form-control" value="08:00" required maxlength="10">
                                    <span class="text-danger">{{ $errors->first('start_time') }}</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>End <span class="text-danger">*</span></label>
                                    <input type="text" name="end_time" class="form-control" value="08:45" required maxlength="10">
                                    <span class="text-danger">{{ $errors->first('end_time') }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Subject <span class="text-danger">*</span></label>
                            {!! Form::select('subject_id', $subjects, null, ['class' => 'form-control select2', 'required' => true, 'placeholder' => 'Select subject']) !!}
                            <span class="text-danger">{{ $errors->first('subject_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Teacher (Clash-Checked)</label>
                            {!! Form::select('teacher_id', ['' => 'Optional'] + $teachers->toArray(), null, ['class' => 'form-control select2']) !!}
                        </div>
                        <div class="form-group">
                            <label>Room</label>
                            <input type="text" name="room" class="form-control" maxlength="50" placeholder="e.g. Room 12 / Bio Lab">
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-info pull-right"><i class="fa fa-plus-circle"></i> Add Slot</button>
                    </div>
                </form>
            </div>
        </div>
        @endif
        <div class="{{ $canManageTimetable ? 'col-md-8' : 'col-md-12' }}">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Weekly Schedule Grid</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Period</th>
                                <th>Time</th>
                                <th>Subject</th>
                                <th>Teacher</th>
                                <th>Room</th>
                                @if($canDeleteTimetable)
                                    <th width="60">Remove</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($entries as $entry)
                                <tr>
                                    <td><strong>{{ $days[$entry->day_of_week] ?? $entry->day_of_week }}</strong></td>
                                    <td>Period {{ $entry->period_number }}</td>
                                    <td>{{ $entry->start_time }} - {{ $entry->end_time }}</td>
                                    <td>{{ optional($entry->subject)->name }}</td>
                                    <td>{{ optional($entry->teacher)->name ?: '-' }}</td>
                                    <td>{{ $entry->room ?: '-' }}</td>
                                    @if($canDeleteTimetable)
                                    <td>
                                        <form action="{{ route('timetable.destroy', $entry->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button>
                                        </form>
                                    </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="{{ $canDeleteTimetable ? 7 : 6 }}" class="text-center text-muted">No timetable entries scheduled for this section yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @else
        <div class="callout callout-info">Select an Academic Year, Grade, and Section to manage its weekly timetable.</div>
    @endif
</section>
@endsection

@section('extraScript')
<script type="text/javascript">
    $(document).ready(function () {
        Generic.initCommonPageJS();
    });
</script>
@endsection
