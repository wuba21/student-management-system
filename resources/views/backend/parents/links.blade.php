@extends('backend.layouts.master')

@section('pageTitle') Parent-Student Accounts @endsection

@section('pageContent')
<section class="content-header">
    <h1>Parent-Student Links <small>Assign Parents to Enrolled Students</small></h1>
</section>
<section class="content">
    <div class="row">
        <div class="col-md-4">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Link Parent Account</h3></div>
                <form novalidate class="validate-form" action="{{ route('parents.links_store') }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Parent User Account <span class="text-danger">*</span></label>
                            <select name="parent_user_id" class="form-control select2" required>
                                <option value="">Select parent user (Role: Parents)</option>
                                @foreach($parentUsers as $pUser)
                                    <option value="{{ $pUser->id }}">{{ $pUser->name }} ({{ $pUser->username }})</option>
                                @endforeach
                            </select>
                            <span class="text-danger">{{ $errors->first('parent_user_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Student <span class="text-danger">*</span></label>
                            <select name="student_id" class="form-control select2" required>
                                <option value="">Select student</option>
                                @foreach($students as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }} {{ $st->student_code ? '('.$st->student_code.')' : '' }}</option>
                                @endforeach
                            </select>
                            <span class="text-danger">{{ $errors->first('student_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Relationship <span class="text-danger">*</span></label>
                            {!! Form::select('relationship', ['Father' => 'Father', 'Mother' => 'Mother', 'Guardian' => 'Guardian', 'Relative' => 'Relative'], 'Guardian', ['class' => 'form-control', 'required' => true]) !!}
                            <span class="text-danger">{{ $errors->first('relationship') }}</span>
                        </div>
                        <div class="checkbox">
                            <label><input type="checkbox" class="dont-style" name="is_primary" value="1"> Primary guardian contact</label>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-info pull-right"><i class="fa fa-link"></i> Link Account</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Linked Parents &amp; Children</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Parent User</th>
                                <th>Student</th>
                                <th>Relationship</th>
                                <th>Primary</th>
                                <th width="60">Remove</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($links as $link)
                                <tr>
                                    <td><strong>{{ $link->parent_name }}</strong> ({{ $link->parent_username }})</td>
                                    <td>{{ $link->student_name }} {{ $link->student_code ? '('.$link->student_code.')' : '' }}</td>
                                    <td>{{ $link->relationship }}</td>
                                    <td>{!! $link->is_primary ? '<span class="label label-success">Primary</span>' : '-' !!}</td>
                                    <td>
                                        <form action="{{ route('parents.links_destroy', $link->id) }}" method="POST" onsubmit="return confirm('Unlink this parent and student?');">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-unlink"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">No parent-student links created yet.</td></tr>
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
