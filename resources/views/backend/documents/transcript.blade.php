@extends('backend.layouts.master')

@section('pageTitle') Official Student Transcript (Grades 9–12) @endsection

@section('pageContent')
<section class="content-header">
    <h1>Official High School Transcript <small>Grades 9–12 Cumulative Academic Record</small></h1>
</section>
<section class="content">
    <div class="box box-default no-print">
        <div class="box-body">
            <form novalidate class="validate-form form-inline" method="GET" action="{{ route('documents.transcript') }}">
                <div class="form-group">
                    <label>Student: <span class="text-danger">*</span></label>
                    <select name="student_id" class="form-control select2" required>
                        <option value="">Select student</option>
                        @foreach($students as $st)
                            <option value="{{ $st->id }}" {{ $student && $student->id === $st->id ? 'selected' : '' }}>
                                {{ $st->name }} {{ $st->student_code ? '('.$st->student_code.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Load Transcript</button>
                @if($student)
                    <button type="button" class="btn btn-default pull-right" onclick="window.print()"><i class="fa fa-print"></i> Print / Save PDF</button>
                @endif
            </form>
        </div>
    </div>

    @if($student)
    <div class="box box-primary">
        <div class="box-body">
            <div class="text-center" style="border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 16px;">
                <h3 style="margin:0;">{{ $appSettings['institute_settings']['name'] ?? config('app.name') }}</h3>
                <div>{{ $appSettings['institute_settings']['address'] ?? '' }}</div>
                <h4 style="margin-top:8px;">OFFICIAL SECONDARY SCHOOL TRANSCRIPT</h4>
            </div>
            <table class="table table-condensed">
                <tr>
                    <th>Student Full Name</th><td>{{ $student->name }}</td>
                    <th>Student Code</th><td>{{ $student->student_code ?: '-' }}</td>
                </tr>
                <tr>
                    <th>Gender / DOB</th><td>{{ $student->gender }} / {{ $student->dob }}</td>
                    <th>Nationality</th><td>{{ $student->nationality }}</td>
                </tr>
            </table>

            @forelse($records as $entry)
                <h4>{{ optional($entry['registration']->class)->name }} — Section {{ optional($entry['registration']->section)->name }} ({{ optional($entry['registration']->acYear)->title }})</h4>
                @if($entry['academic_record'])
                    <p><strong>Annual Promotion Status:</strong> {{ $entry['academic_record']->final_result }}</p>
                @endif
                <table class="table table-bordered table-condensed">
                    <thead><tr><th>Exam</th><th>Subject</th><th>Total Marks</th><th>Grade</th><th>Point</th></tr></thead>
                    <tbody>
                        @forelse($entry['marks'] as $mark)
                            <tr>
                                <td>{{ optional($mark->exam)->name }}</td>
                                <td>{{ optional($mark->subject)->name }}</td>
                                <td>{{ $mark->total_marks }}</td>
                                <td>{{ $mark->grade }}</td>
                                <td>{{ $mark->point }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">No published subject marks recorded for this academic year.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @empty
                <p class="text-muted">No registrations found for this student.</p>
            @endforelse
        </div>
    </div>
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
