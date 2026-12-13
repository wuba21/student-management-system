@extends('backend.layouts.master')

@section('pageTitle') {{ $assignment->title }} @endsection

@section('pageContent')
<section class="content-header">
    <h1>{{ $assignment->title }} <small>{{ optional($assignment->subject)->name }}</small></h1>
</section>
<section class="content">
    <div class="box box-info">
        <div class="box-body">
            <p>{{ $assignment->description }}</p>
            <p><strong>Due Date:</strong> {{ $assignment->due_date ? $assignment->due_date->format('Y-m-d') : '-' }} | <strong>Max Marks:</strong> {{ $assignment->max_marks }}</p>
            @if($assignment->attachment)
                <a href="{{ route('assignments.download', ['assignment', $assignment->id]) }}" class="btn btn-default btn-sm"><i class="fa fa-download"></i> Download Assignment File</a>
            @endif
        </div>
    </div>

    <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Your Submission</h3></div>
        <form novalidate class="validate-form" action="{{ route('assignments.submit', $assignment->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="box-body">
                @if($submission && $submission->marks_obtained !== null)
                    <div class="alert alert-success">
                        <strong>Graded:</strong> {{ $submission->marks_obtained }} / {{ $assignment->max_marks }}
                        @if($submission->feedback) — {{ $submission->feedback }} @endif
                    </div>
                @endif
                <div class="form-group">
                    <label>Notes / Answer <span class="text-danger">*</span></label>
                    <textarea name="notes" class="form-control" rows="4" required maxlength="4000">{{ old('notes', optional($submission)->notes) }}</textarea>
                    <span class="text-danger">{{ $errors->first('notes') }}</span>
                </div>
                <div class="form-group">
                    <label>Upload File (PDF/DOC/Image, max 5MB)</label>
                    <input type="file" name="attachment" class="form-control">
                </div>
            </div>
            <div class="box-footer">
                <a href="{{ route('assignments.index') }}" class="btn btn-default">Back</a>
                <button type="submit" class="btn btn-primary pull-right"><i class="fa fa-send"></i> Submit Work</button>
            </div>
        </form>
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
