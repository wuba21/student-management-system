@extends('backend.layouts.master')

@section('pageTitle') Fee Categories @endsection

@section('pageContent')
<section class="content-header">
    <h1>Fee Categories <small>Ethiopian Birr (ETB) Fee Setup</small></h1>
</section>
<section class="content">
    <div class="row">
        <div class="col-md-4">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Add Fee Category</h3></div>
                <form novalidate class="validate-form" action="{{ route('fees.categories_store') }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Category Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Monthly Tuition, Registration Fee, Lab Fee" required maxlength="120" value="{{ old('name') }}">
                            <span class="text-danger">{{ $errors->first('name') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Code</label>
                            <input type="text" name="code" class="form-control" placeholder="e.g. TUI, REG, LAB" maxlength="40" value="{{ old('code') }}">
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="2" maxlength="500">{{ old('description') }}</textarea>
                        </div>
                        <div class="checkbox">
                            <label><input type="checkbox" class="dont-style" name="is_mandatory" value="1"> Mandatory for all enrolled students</label>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-info pull-right"><i class="fa fa-plus-circle"></i> Save Category</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Configured Fee Categories</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Code</th>
                                <th>Mandatory</th>
                                <th>Description</th>
                                <th width="80">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categories as $category)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td><strong>{{ $category->name }}</strong></td>
                                    <td>{{ $category->code ?: '-' }}</td>
                                    <td>{!! $category->is_mandatory ? '<span class="label label-success">Yes</span>' : '<span class="label label-default">No</span>' !!}</td>
                                    <td>{{ $category->description ?: '-' }}</td>
                                    <td>
                                        <form action="{{ route('fees.categories_destroy', $category->id) }}" method="POST" onsubmit="return confirm('Delete this fee category?');">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">No fee categories configured yet.</td></tr>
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
