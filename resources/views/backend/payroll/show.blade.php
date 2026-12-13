@extends('backend.layouts.master')

@section('pageTitle') {{ $run->title }} @endsection

@section('pageContent')
<section class="content-header">
    <h1>{{ $run->title }} <small>Status: {{ $run->status }}</small></h1>
</section>
<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">Payroll Sheet (ETB)</h3>
            <div class="pull-right">
                @if($run->status !== 'PAID')
                    <form action="{{ route('payroll.run_approve', $run->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Approve and mark all items as PAID?');">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-check"></i> Approve &amp; Mark Paid</button>
                    </form>
                @endif
                <a href="{{ route('payroll.runs') }}" class="btn btn-default btn-sm">Back</a>
            </div>
        </div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Basic (ETB)</th>
                        <th>Allowances</th>
                        <th>Gross Pay</th>
                        <th>Income Tax</th>
                        <th>Pension (7%)</th>
                        <th>Net Pay (ETB)</th>
                        <th>Status</th>
                        <th>Payslip</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($run->items as $item)
                        <tr>
                            <td>{{ optional($item->employee)->name }}</td>
                            <td>{{ number_format($item->basic_salary, 2) }}</td>
                            <td>{{ number_format($item->total_allowances, 2) }}</td>
                            <td>{{ number_format($item->gross_pay, 2) }}</td>
                            <td>{{ number_format($item->income_tax, 2) }}</td>
                            <td>{{ number_format($item->pension_deduction, 2) }}</td>
                            <td><strong>ETB {{ number_format($item->net_pay, 2) }}</strong></td>
                            <td><span class="label label-{{ $item->payment_status === 'PAID' ? 'success' : 'warning' }}">{{ $item->payment_status }}</span></td>
                            <td>
                                <a href="{{ route('payroll.payslip', $item->id) }}" target="_blank" class="btn btn-default btn-xs">
                                    <i class="fa fa-print"></i> Payslip
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th>Totals</th>
                        <th>{{ number_format($run->items->sum('basic_salary'), 2) }}</th>
                        <th>{{ number_format($run->items->sum('total_allowances'), 2) }}</th>
                        <th>{{ number_format($run->items->sum('gross_pay'), 2) }}</th>
                        <th>{{ number_format($run->items->sum('income_tax'), 2) }}</th>
                        <th>{{ number_format($run->items->sum('pension_deduction'), 2) }}</th>
                        <th>ETB {{ number_format($run->items->sum('net_pay'), 2) }}</th>
                        <th colspan="2"></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>
@endsection
