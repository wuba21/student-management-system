@extends('backend.layouts.master')

@section('pageTitle') Staff Salary Structures (ETB) @endsection

@section('pageContent')
<section class="content-header">
    <h1>Staff Salary Structures <small>Ethiopian Birr (ETB) &amp; Pension Setup</small></h1>
</section>
<section class="content">
    <div class="row">
        <div class="col-md-4">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Configure Employee Salary</h3></div>
                <form novalidate class="validate-form" action="{{ route('payroll.structures_store') }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Employee / Teacher <span class="text-danger">*</span></label>
                            <select name="employee_id" class="form-control select2" required>
                                <option value="">Select active employee</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->designation }})</option>
                                @endforeach
                            </select>
                            <span class="text-danger">{{ $errors->first('employee_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Basic Salary (ETB) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="basic_salary" class="form-control" required>
                            <span class="text-danger">{{ $errors->first('basic_salary') }}</span>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Housing</label>
                                    <input type="number" step="0.01" min="0" name="housing_allowance" class="form-control" value="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Transport</label>
                                    <input type="number" step="0.01" min="0" name="transport_allowance" class="form-control" value="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Position</label>
                                    <input type="number" step="0.01" min="0" name="position_allowance" class="form-control" value="0">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Employee Pension (%)</label>
                                    <input type="number" step="0.01" min="0" max="25" name="employee_pension_rate" class="form-control" value="7.00">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Employer Pension (%)</label>
                                    <input type="number" step="0.01" min="0" max="25" name="employer_pension_rate" class="form-control" value="11.00">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Bank Name</label>
                                    <input type="text" name="bank_name" class="form-control" placeholder="e.g. CBE, Awash, Dashen" maxlength="120">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Bank Account No</label>
                                    <input type="text" name="bank_account" class="form-control" maxlength="80">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-info pull-right"><i class="fa fa-save"></i> Save Salary Structure</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Configured Staff Salaries</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Basic (ETB)</th>
                                <th>Allowances (ETB)</th>
                                <th>Pension (%)</th>
                                <th>Bank Account</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($structures as $st)
                                <tr>
                                    <td><strong>{{ optional($st->employee)->name }}</strong><br><small>{{ optional($st->employee)->designation }}</small></td>
                                    <td>ETB {{ number_format($st->basic_salary, 2) }}</td>
                                    <td>ETB {{ number_format($st->housing_allowance + $st->transport_allowance + $st->position_allowance, 2) }}</td>
                                    <td>{{ $st->employee_pension_rate }}% / {{ $st->employer_pension_rate }}%</td>
                                    <td>{{ $st->bank_name ? $st->bank_name.' — '.$st->bank_account : '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">No salary structures configured yet.</td></tr>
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
