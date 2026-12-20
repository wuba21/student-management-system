@extends('backend.layouts.master')

@section('pageTitle') Fee Collection &amp; Defaulters Report @endsection

@section('pageContent')
<section class="content-header">
    <h1>Fee Reports <small>Collections &amp; Defaulters (ETB)</small></h1>
</section>
<section class="content">
    <div class="box box-default no-print">
        <div class="box-body">
            <form method="GET" action="{{ route('fees.reports') }}" class="form-inline">
                <label>Academic Year:</label>
                {!! Form::select('academic_year_id', ['0' => 'All Years'] + $academicYears->toArray(), $selectedYear, ['class' => 'form-control']) !!}
                <label>Grade:</label>
                {!! Form::select('class_id', ['0' => 'All Grades'] + $classes->toArray(), $selectedClass, ['class' => 'form-control']) !!}
                <button type="submit" class="btn btn-primary">Load Report</button>
                <button type="button" class="btn btn-default pull-right" onclick="window.print()"><i class="fa fa-print"></i> Print Report</button>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3 col-xs-6">
            <div class="small-box bg-aqua"><div class="inner"><h4>ETB {{ number_format($summary['billed'], 2) }}</h4><p>Total Billed</p></div></div>
        </div>
        <div class="col-md-3 col-xs-6">
            <div class="small-box bg-green"><div class="inner"><h4>ETB {{ number_format($summary['collected'], 2) }}</h4><p>Total Collected</p></div></div>
        </div>
        <div class="col-md-3 col-xs-6">
            <div class="small-box bg-red"><div class="inner"><h4>ETB {{ number_format($summary['outstanding'], 2) }}</h4><p>Outstanding Balance</p></div></div>
        </div>
        <div class="col-md-3 col-xs-6">
            <div class="small-box bg-yellow"><div class="inner"><h4>{{ $summary['defaulters_count'] }}</h4><p>Unpaid / Partial Invoices</p></div></div>
        </div>
    </div>

    <div class="box box-danger">
        <div class="box-header with-border">
            <h3 class="box-title">Outstanding Fee Defaulters</h3>
            <form method="POST" action="{{ route('fees.send_reminders') }}" class="form-inline pull-right no-print" onsubmit="return confirm('Send due reminders to all listed defaulters?');">
                @csrf
                <input type="hidden" name="academic_year_id" value="{{ $selectedYear }}">
                <input type="hidden" name="class_id" value="{{ $selectedClass }}">
                <label style="font-weight:normal; margin-right:6px;">
                    <input type="checkbox" name="send_sms" value="1"> Include SMS
                </label>
                <button type="submit" class="btn btn-warning btn-sm"><i class="fa fa-bell"></i> Send Fee Due Reminders</button>
            </form>
        </div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Student</th>
                        <th>Regi No</th>
                        <th>Grade</th>
                        <th>Title</th>
                        <th>Net (ETB)</th>
                        <th>Paid (ETB)</th>
                        <th>Balance (ETB)</th>
                        <th>Due Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($defaulters as $inv)
                        <tr>
                            <td><a href="{{ route('fees.invoice_show', $inv->id) }}">{{ $inv->invoice_no }}</a></td>
                            <td>{{ optional($inv->student)->name }}</td>
                            <td>{{ optional($inv->registration)->regi_no }}</td>
                            <td>{{ optional($inv->classInfo)->name }}</td>
                            <td>{{ $inv->title }}</td>
                            <td>{{ number_format($inv->net_amount, 2) }}</td>
                            <td>{{ number_format($inv->paid_amount, 2) }}</td>
                            <td><strong class="text-danger">{{ number_format($inv->balance, 2) }}</strong></td>
                            <td>{{ $inv->due_date ? $inv->due_date->format('Y-m-d') : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted">No unpaid or partial invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
