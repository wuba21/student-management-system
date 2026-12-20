@extends('backend.layouts.master')

@section('pageTitle') @lang('backend.work_outside') @endsection

@section('pageContent')
    <section class="content-header">
        <h1>
            @lang('backend.work_outside')
            <small>Assign Field Work / Off-Campus Duty</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ URL::route('user.dashboard') }}"><i class="fa fa-dashboard"></i> @lang('backend.dashboard')</a></li>
            <li><a href="{{ URL::route('hrm.work_outside.index') }}">@lang('backend.work_outside')</a></li>
            <li class="active">Add</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="box box-info">
                    <form novalidate class="validate-form" action="{{ URL::route('hrm.work_outside.store') }}" method="post" enctype="multipart/form-data">
                        <div class="box-header with-border">
                            <h3 class="box-title">Add Work Outside Record <span class="text-danger">* Required fields</span></h3>
                        </div>
                        <div class="box-body">
                            @csrf
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="employee_id">Employee <span class="text-danger">*</span></label>
                                        {!! Form::select('employee_id', $employees, old('employee_id'), ['placeholder' => 'Pick an employee...', 'class' => 'form-control select2', 'required' => 'true']) !!}
                                        <span class="text-danger">{{ $errors->first('employee_id') }}</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="duty_type">Duty Type <span class="text-danger">*</span></label>
                                        {!! Form::select('duty_type', $dutyTypes, old('duty_type'), ['placeholder' => 'Select duty type...', 'class' => 'form-control select2', 'required' => 'true']) !!}
                                        <span class="text-danger">{{ $errors->first('duty_type') }}</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="destination">Destination / Location <span class="text-danger">*</span></label>
                                        <input type="text" name="destination" class="form-control" value="{{ old('destination') }}" placeholder="e.g. Majang Zone Education Office" required maxlength="200">
                                        <span class="text-danger">{{ $errors->first('destination') }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group has-feedback">
                                        <label for="work_date">Start Date <span class="text-danger">*</span></label>
                                        <input type="text" name="work_date" class="form-control date_picker" value="{{ old('work_date', date('d/m/Y')) }}" placeholder="DD/MM/YYYY" required>
                                        <span class="fa fa-calendar form-control-feedback"></span>
                                        <span class="text-danger">{{ $errors->first('work_date') }}</span>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group has-feedback">
                                        <label for="end_date">End Date (Optional)</label>
                                        <input type="text" name="end_date" class="form-control date_picker_with_clear" value="{{ old('end_date') }}" placeholder="DD/MM/YYYY">
                                        <span class="fa fa-calendar form-control-feedback"></span>
                                        <span class="text-danger">{{ $errors->first('end_date') }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="document">Supporting Letter (PDF / Image)</label>
                                        <input type="file" name="document" class="form-control" accept=".jpeg,.jpg,.png,.pdf,.doc,.docx">
                                        <span class="text-danger">{{ $errors->first('document') }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="purpose">Purpose / Official Duty Details <span class="text-danger">*</span></label>
                                        <textarea name="purpose" rows="3" class="form-control" required maxlength="1000" placeholder="Describe the official assignment outside school">{{ old('purpose') }}</textarea>
                                        <span class="text-danger">{{ $errors->first('purpose') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="box-footer">
                            <a href="{{ URL::route('hrm.work_outside.index') }}" class="btn btn-default">Cancel</a>
                            <button type="submit" class="btn btn-info pull-right"><i class="fa fa-check-circle"></i> Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('extraScript')
    <script type="text/javascript">
        $(document).ready(function () {
            if (typeof Generic !== 'undefined' && Generic.initCommonPageJS) {
                Generic.initCommonPageJS();
            }
        });
    </script>
@endsection
