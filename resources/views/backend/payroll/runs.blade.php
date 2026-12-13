@extends('backend.layouts.master')

@section('pageTitle') Monthly Payroll Runs @endsection

@section('pageContent')
<section class="content-header">
    <h1>Monthly Payroll Runs <small>Ethiopian Income Tax &amp; Pension Auto-Calculation (ETB)</small></h1>
</section>
<section class="content">
    <div class="row">
        <div class="col-md-4">
            <div class="box box-success">
                <div class="box-header with-border"><h3 class="box-title">Generate Monthly Payroll</h3></div>
                <form novalidate class="validate-form" action="{{ route('payroll.runs_store') }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Academic Year</label>
                            {!! Form::select('academic_year_id', ['' => 'Optional'] + $academicYears->toArray(), null, ['class' => 'form-control']) !!}
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Month (1–12) <span class="text-danger">*</span></label>
                                    <input type="number" min="1" max="12" name="payroll_month" class="form-control" value="{{ now()->month }}" required>
                                    <span class="text-danger">{{ $errors->first('payroll_month') }}</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Year <span class="text-danger">*</span></label>
                                    <input type="number" min="2000" max="2100" name="payroll_year" class="form-control" value="{{ now()->year }}" required>
                                    <span class="text-danger">{{ $errors->first('payroll_year') }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Payroll Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" value="{{ now()->format('F Y') }} Staff Payroll" required maxlength="160">
                            <span class="text-danger">{{ $errors->first('title') }}</span>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-success pull-right"><i class="fa fa-calculator"></i> Generate Payroll</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Payroll Run History</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Period</th>
                                <th>Staff Count</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($runs as $run)
                                <tr>
                                    <td><strong>{{ $run->title }}</strong></td>
                                    <td>{{ str_pad($run->payroll_month, 2, '0', STR_PAD_LEFT) }} / {{ $run->payroll_year }}</td>
                                    <td>{{ $run->items_count }}</td>
                                    <td><span class="label label-{{ $run->status === 'PAID' ? 'success' : 'warning' }}">{{ $run->status }}</span></td>
                                    <td>
                                        <a href="{{ route('payroll.run_show', $run->id) }}" class="btn btn-primary btn-xs">
                                            <i class="fa fa-eye"></i> Open Sheet
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">No payroll runs generated yet.</td></tr>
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
