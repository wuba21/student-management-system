@extends('backend.layouts.master')

@section('pageTitle') My Homework &amp; Assignments @endsection

@section('pageContent')
<section class="content-header">
    <h1>My Homework &amp; Assignments</h1>
</section>
<section class="content">
    <div class="box box-primary">
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Title</th>
                        <th>Due Date</th>
                        <th>Max Marks</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assignments as $assignment)
                        <tr>
                            <td>{{ optional($assignment->subject)->name }}</td>
                            <td><strong>{{ $assignment->title }}</strong></td>
                            <td>{{ $assignment->due_date ? $assignment->due_date->format('Y-m-d') : '-' }}</td>
                            <td>{{ $assignment->max_marks }}</td>
                            <td><a href="{{ route('assignments.show', $assignment->id) }}" class="btn btn-primary btn-xs">Open / Submit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">No assignments posted for your class yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
