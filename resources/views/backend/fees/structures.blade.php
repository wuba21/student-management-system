@extends('backend.layouts.master')

@section('pageTitle') Fee Structures (ETB) @endsection

@section('pageContent')
<section class="content-header">
    <h1>Fee Structures <small>Grade &amp; Academic Year Rates (ETB)</small></h1>
</section>
<section class="content">
    <div class="row">
        <div class="col-md-4">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Add Fee Structure</h3></div>
                <form novalidate class="validate-form" action="{{ route('fees.structures_store') }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Academic Year <span class="text-danger">*</span></label>
                            {!! Form::select('academic_year_id', $academicYears, $selectedYear ?: null, ['class' => 'form-control select2', 'required' => true, 'placeholder' => 'Select academic year']) !!}
                            <span class="text-danger">{{ $errors->first('academic_year_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Grade / Class <span class="text-danger">*</span></label>
                            {!! Form::select('class_id', $classes, null, ['class' => 'form-control select2', 'required' => true, 'placeholder' => 'Select grade']) !!}
                            <span class="text-danger">{{ $errors->first('class_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Fee Category <span class="text-danger">*</span></label>
                            {!! Form::select('fee_category_id', $categories, null, ['class' => 'form-control select2', 'required' => true, 'placeholder' => 'Select category']) !!}
                            <span class="text-danger">{{ $errors->first('fee_category_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Amount (ETB) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required placeholder="e.g. 2500.00">
                            <span class="text-danger">{{ $errors->first('amount') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Frequency <span class="text-danger">*</span></label>
                            {!! Form::select('frequency', $frequencies, 'SEMESTER', ['class' => 'form-control', 'required' => true]) !!}
                            <span class="text-danger">{{ $errors->first('frequency') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Default Due Date</label>
                            <input type="date" name="due_date" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Notes</label>
                            <input type="text" name="description" class="form-control" maxlength="500">
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-info pull-right"><i class="fa fa-save"></i> Save Structure</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Fee Structures</h3>
                    <form method="GET" action="{{ route('fees.structures') }}" class="form-inline pull-right">
                        {!! Form::select('academic_year_id', ['0' => 'All Years'] + $academicYears->toArray(), $selectedYear, ['class' => 'form-control input-sm']) !!}
                        {!! Form::select('class_id', ['0' => 'All Grades'] + $classes->toArray(), $selectedClass, ['class' => 'form-control input-sm']) !!}
                        <button type="submit" class="btn btn-default btn-sm">Filter</button>
                    </form>
                </div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Academic Year</th>
                                <th>Grade</th>
                                <th>Category</th>
                                <th>Amount (ETB)</th>
                                <th>Frequency</th>
                                <th>Due Date</th>
                                <th width="70">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($structures as $structure)
                                <tr>
                                    <td>{{ optional($structure->academicYear)->title }}</td>
                                    <td>{{ optional($structure->classInfo)->name }}</td>
                                    <td>{{ optional($structure->category)->name }}</td>
                                    <td><strong>ETB {{ number_format($structure->amount, 2) }}</strong></td>
                                    <td>{{ $frequencies[$structure->frequency] ?? $structure->frequency }}</td>
                                    <td>{{ $structure->due_date ? $structure->due_date->format('Y-m-d') : '-' }}</td>
                                    <td>
                                        <form action="{{ route('fees.structures_destroy', $structure->id) }}" method="POST" onsubmit="return confirm('Delete this fee structure?');">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">No fee structures found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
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
    });
</script>
@endsection
