@extends('backend.layouts.master')

@section('pageTitle') Invoice {{ $invoice->invoice_no }} @endsection

@section('pageContent')
<section class="content-header">
    <h1>Invoice Details <small>{{ $invoice->invoice_no }}</small></h1>
</section>
<section class="content">
    <div class="row">
        <div class="col-md-5">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Student &amp; Fee Summary</h3>
                    <a href="{{ route('fees.invoices') }}" class="btn btn-default btn-xs pull-right">Back to Invoices</a>
                </div>
                <div class="box-body">
                    <table class="table table-condensed">
                        <tr><th>Student</th><td>{{ optional($invoice->student)->name }}</td></tr>
                        <tr><th>Regi No</th><td>{{ optional($invoice->registration)->regi_no }}</td></tr>
                        <tr><th>Grade</th><td>{{ optional($invoice->classInfo)->name }}</td></tr>
                        <tr><th>Academic Year</th><td>{{ optional($invoice->academicYear)->title }}</td></tr>
                        <tr><th>Title</th><td>{{ $invoice->title }}</td></tr>
                        <tr><th>Subtotal</th><td>ETB {{ number_format($invoice->subtotal, 2) }}</td></tr>
                        <tr><th>Discount</th><td>ETB {{ number_format($invoice->discount_amount, 2) }}</td></tr>
                        <tr><th>Net Payable</th><td><strong>ETB {{ number_format($invoice->net_amount, 2) }}</strong></td></tr>
                        <tr><th>Paid</th><td>ETB {{ number_format($invoice->paid_amount, 2) }}</td></tr>
                        <tr><th>Remaining Balance</th><td><strong class="text-danger">ETB {{ number_format($invoice->balance, 2) }}</strong></td></tr>
                        <tr><th>Status</th><td><span class="label label-info">{{ $invoice->status }}</span></td></tr>
                    </table>
                </div>
            </div>

            @if($invoice->balance > 0)
            <div class="box box-success">
                <div class="box-header with-border"><h3 class="box-title">Record Payment (ETB)</h3></div>
                <form novalidate class="validate-form" action="{{ route('fees.payment_collect', $invoice->id) }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Amount (ETB) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" max="{{ $invoice->balance }}" name="amount" value="{{ $invoice->balance }}" class="form-control" required>
                            <span class="text-danger">{{ $errors->first('amount') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Payment Method <span class="text-danger">*</span></label>
                            {!! Form::select('payment_method', $paymentMethods, 'CASH', ['class' => 'form-control', 'required' => true]) !!}
                            <span class="text-danger">{{ $errors->first('payment_method') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Bank / Telebirr Reference No</label>
                            <input type="text" name="reference_no" class="form-control" maxlength="100" placeholder="Optional transaction ref">
                        </div>
                        <div class="form-group">
                            <label>Payment Date <span class="text-danger">*</span></label>
                            <input type="date" name="paid_at" value="{{ now()->format('Y-m-d') }}" class="form-control" required>
                            <span class="text-danger">{{ $errors->first('paid_at') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Notes</label>
                            <input type="text" name="notes" class="form-control" maxlength="500">
                        </div>
                        <div class="checkbox">
                            <label><input type="checkbox" class="dont-style" name="send_sms" value="1"> Send SMS receipt notification to parent (when Twilio enabled)</label>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-success pull-right"><i class="fa fa-check-circle"></i> Record Payment &amp; Issue Receipt</button>
                    </div>
                </form>
            </div>
            @if(!empty($configuredGateways))
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Online Payment Gateway (ETB)</h3></div>
                <form action="{{ route('fees.pay_online', $invoice->id) }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Gateway</label>
                            <select name="gateway" class="form-control" required>
                                @foreach($configuredGateways as $gwKey => $gwLabel)
                                    <option value="{{ $gwKey }}">{{ $gwLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Amount (ETB)</label>
                            <input type="number" step="0.01" min="1" max="{{ $invoice->balance }}" name="amount" value="{{ $invoice->balance }}" class="form-control" required>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-primary pull-right"><i class="fa fa-credit-card"></i> Pay Online Now</button>
                    </div>
                </form>
            </div>
            @endif
            @endif
        </div>

        <div class="col-md-7">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Payment History &amp; Receipts</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Receipt #</th>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Ref</th>
                                <th>Amount (ETB)</th>
                                <th>Received By</th>
                                <th>Print</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($invoice->payments as $payment)
                                <tr>
                                    <td><code>{{ $payment->receipt_no }}</code></td>
                                    <td>{{ $payment->paid_at ? $payment->paid_at->format('Y-m-d') : '-' }}</td>
                                    <td>{{ $paymentMethods[$payment->payment_method] ?? $payment->payment_method }}</td>
                                    <td>{{ $payment->reference_no ?: '-' }}</td>
                                    <td><strong>ETB {{ number_format($payment->amount, 2) }}</strong></td>
                                    <td>{{ optional($payment->receiver)->name ?: '-' }}</td>
                                    <td>
                                        <a href="{{ route('fees.receipt', $payment->id) }}" target="_blank" class="btn btn-default btn-xs">
                                            <i class="fa fa-print"></i> Receipt
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">No payments recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if(isset($onlineTransactions) && $onlineTransactions->isNotEmpty())
            <div class="box box-default">
                <div class="box-header with-border"><h3 class="box-title">Online Checkout Attempts (Chapa / Telebirr)</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-condensed">
                        <thead>
                            <tr><th>Reference</th><th>Gateway</th><th>Amount (ETB)</th><th>Status</th><th>Gateway Ref</th></tr>
                        </thead>
                        <tbody>
                            @foreach($onlineTransactions as $tx)
                                <tr>
                                    <td><code>{{ $tx->tx_ref }}</code></td>
                                    <td>{{ strtoupper($tx->gateway) }}</td>
                                    <td>ETB {{ number_format($tx->amount, 2) }}</td>
                                    <td><span class="label label-{{ $tx->status === 'PAID' ? 'success' : ($tx->status === 'FAILED' ? 'danger' : 'warning') }}">{{ $tx->status }}</span></td>
                                    <td>{{ $tx->gateway_reference ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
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
