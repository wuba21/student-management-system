@extends('backend.layouts.master')

@section('pageTitle') {{ $assignment->title }} @endsection

@section('pageContent')
<section class="content-header">
    <h1>Assignment Grading <small>{{ $assignment->title }}</small></h1>
</section>
<section class="content">
    <div class="box box-info">
        <div class="box-header with-border">
            <h3 class="box-title">{{ optional($assignment->classInfo)->name }} — {{ optional($assignment->subject)->name }}</h3>
            <a href="{{ route('assignments.index') }}" class="btn btn-default btn-xs pull-right">Back</a>
        </div>
        <div class="box-body">
            <p>{{ $assignment->description }}</p>
            <p><strong>Due Date:</strong> {{ $assignment->due_date ? $assignment->due_date->format('Y-m-d') : '-' }} | <strong>Max Marks:</strong> {{ $assignment->max_marks }}</p>
            @if($assignment->attachment)
                <a href="{{ route('assignments.download', ['assignment', $assignment->id]) }}" class="btn btn-default btn-sm"><i class="fa fa-download"></i> Download Attachment</a>
            @endif
        </div>
    </div>

    <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Student Submissions ({{ $submissions->count() }})</h3></div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Regi No</th>
                        <th>Submitted At</th>
                        <th>Answer / File</th>
                        <th>Grade &amp; Feedback</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($submissions as $sub)
                        <tr>
                            <td>{{ optional($sub->student)->name }}</td>
                            <td>{{ optional($sub->registration)->regi_no }}</td>
                            <td>{{ $sub->submitted_at ? $sub->submitted_at->format('Y-m-d H:i') : '-' }}</td>
                            <td>
                                {{ $sub->notes }}
                                @if($sub->attachment)
                                    <br><a href="{{ route('assignments.download', ['submission', $sub->id]) }}" class="btn btn-xs btn-default"><i class="fa fa-download"></i> File</a>
                                @endif
                            </td>
                            <td>
                                <form novalidate class="validate-form form-inline" action="{{ route('assignments.grade', $sub->id) }}" method="POST">
                                    @csrf
                                    <div class="form-group">
                                        <input type="number" step="0.5" min="0" max="{{ $assignment->max_marks }}" name="marks_obtained" value="{{ $sub->marks_obtained }}" class="form-control input-sm" style="width:80px;" placeholder="Marks" required>
                                    </div>
                                    <div class="form-group">
                                        <input type="text" name="feedback" value="{{ $sub->feedback }}" class="form-control input-sm" placeholder="Feedback">
                                    </div>
                                    <button type="submit" class="btn btn-success btn-xs">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">No student submissions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection

@section('extraScript')
<script type="text/javascript">
    $(document).ready(function () {
        Generic.initCommonPageJS();
    });
</script>
@endsection
