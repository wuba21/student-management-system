@extends('backend.layouts.master')

@section('pageTitle') Homework &amp; Assignments @endsection

@section('pageContent')
<section class="content-header">
    <h1>Homework &amp; Assignments <small>Course Materials &amp; Student Submissions</small></h1>
</section>
<section class="content">
    <div class="box box-default">
        <div class="box-body">
            <form method="GET" action="{{ route('assignments.index') }}" class="form-inline">
                <label>Academic Year:</label>
                {!! Form::select('academic_year_id', ['0' => 'Select Year'] + $academicYears->toArray(), $selectedYear, ['class' => 'form-control']) !!}
                <label>Grade:</label>
                {!! Form::select('class_id', ['0' => 'All Grades'] + $classes->toArray(), $selectedClass, ['class' => 'form-control', 'onchange' => 'this.form.submit()']) !!}
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>
    </div>

    <div class="row">
        @can('assignments.store')
        <div class="col-md-4">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Publish Homework / Material</h3></div>
                <form novalidate class="validate-form" action="{{ route('assignments.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Academic Year <span class="text-danger">*</span></label>
                            {!! Form::select('academic_year_id', $academicYears, $selectedYear ?: null, ['class' => 'form-control', 'required' => true]) !!}
                            <span class="text-danger">{{ $errors->first('academic_year_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Grade <span class="text-danger">*</span></label>
                            {!! Form::select('class_id', $classes, $selectedClass ?: null, ['id' => 'assignment_class_id', 'class' => 'form-control', 'required' => true, 'placeholder' => 'Select grade']) !!}
                            <span class="text-danger">{{ $errors->first('class_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Section (Optional — leave blank for all sections)</label>
                            {!! Form::select('section_id', ['' => 'All Sections'] + $sections->toArray(), null, ['id' => 'assignment_section_id', 'class' => 'form-control']) !!}
                        </div>
                        <div class="form-group">
                            <label>Subject <span class="text-danger">*</span></label>
                            {!! Form::select('subject_id', $subjects, null, ['id' => 'assignment_subject_id', 'class' => 'form-control select2', 'required' => true, 'placeholder' => 'Select subject']) !!}
                            <span class="text-danger">{{ $errors->first('subject_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required maxlength="200">
                            <span class="text-danger">{{ $errors->first('title') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Instructions <span class="text-danger">*</span></label>
                            <textarea name="description" class="form-control" rows="4" required maxlength="5000"></textarea>
                            <span class="text-danger">{{ $errors->first('description') }}</span>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Due Date <span class="text-danger">*</span></label>
                                    <input type="date" name="due_date" class="form-control" value="{{ now()->addDays(7)->format('Y-m-d') }}" required>
                                    <span class="text-danger">{{ $errors->first('due_date') }}</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Max Marks <span class="text-danger">*</span></label>
                                    <input type="number" step="0.5" min="1" name="max_marks" class="form-control" value="10" required>
                                    <span class="text-danger">{{ $errors->first('max_marks') }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Attachment (PDF/DOC/Image, max 5MB)</label>
                            <input type="file" name="attachment" class="form-control">
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-info pull-right"><i class="fa fa-upload"></i> Publish</button>
                    </div>
                </form>
            </div>
        </div>
        @endcan
        <div class="{{ auth()->user()->can('assignments.store') ? 'col-md-8' : 'col-md-12' }}">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Published Assignments</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Grade / Section</th>
                                <th>Subject</th>
                                <th>Due Date</th>
                                <th>Submissions</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($assignments as $assignment)
                                <tr>
                                    <td><strong>{{ $assignment->title }}</strong><br><small class="text-muted">Max: {{ $assignment->max_marks }}</small></td>
                                    <td>{{ optional($assignment->classInfo)->name }} {{ $assignment->section ? '('.$assignment->section->name.')' : '(All)' }}</td>
                                    <td>{{ optional($assignment->subject)->name }}</td>
                                    <td>{{ $assignment->due_date ? $assignment->due_date->format('Y-m-d') : '-' }}</td>
                                    <td><span class="badge bg-blue">{{ $assignment->submissions_count }}</span></td>
                                    <td>
                                        <a href="{{ route('assignments.show', $assignment->id) }}" class="btn btn-primary btn-xs"><i class="fa fa-folder-open"></i> Grade</a>
                                        <form action="{{ route('assignments.destroy', $assignment->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete assignment?');">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">No assignments published yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="text-right">{{ $assignments->appends(request()->query())->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('extraScript')
<script type="text/javascript">
    $(document).ready(function () {
        Generic.initCommonPageJS();
        $('#assignment_class_id').on('change', function () {
            var classId = $(this).val();
            var $sectionSelect = $('#assignment_section_id');
            var $subjectSelect = $('#assignment_subject_id');
            $sectionSelect.html('<option value="">All Sections</option>');
            $subjectSelect.empty().append('<option value="">Select subject</option>').trigger('change');
            if (!classId) {
                return;
            }
            axios.get('{{ route('public.section') }}', { params: { class: classId } }).then(function (res) {
                $.each(res.data || [], function (_, item) {
                    $sectionSelect.append($('<option>', { value: item.id, text: item.text }));
                });
            });
            axios.get('{{ route('public.subjects') }}', { params: { class: classId } }).then(function (res) {
                $.each(res.data || [], function (_, item) {
                    $subjectSelect.append($('<option>', { value: item.id, text: item.text }));
                });
                $subjectSelect.trigger('change');
            });
        });
    });
</script>
@endsection
