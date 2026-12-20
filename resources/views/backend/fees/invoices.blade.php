@extends('backend.layouts.master')

@section('pageTitle') Student Fee Invoices @endsection

@section('pageContent')
<section class="content-header">
    <h1>Student Fee Invoices <small>Tuition &amp; School Fees (ETB)</small></h1>
</section>
<section class="content">
    <div class="row">
        <div class="col-md-6">
            <div class="box box-success">
                <div class="box-header with-border"><h3 class="box-title">Bulk Generate Invoices for a Grade</h3></div>
                <form novalidate class="validate-form" action="{{ route('fees.invoices_bulk') }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Fee Structure <span class="text-danger">*</span></label>
                            <select name="fee_structure_id" class="form-control select2" required>
                                <option value="">Select fee structure</option>
                                @foreach($structures as $st)
                                    <option value="{{ $st->id }}">
                                        {{ optional($st->academicYear)->title }} | {{ optional($st->classInfo)->name }} | {{ optional($st->category)->name }} — ETB {{ number_format($st->amount, 2) }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="text-danger">{{ $errors->first('fee_structure_id') }}</span>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Invoice Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" required placeholder="e.g. Semester 1 Tuition">
                                    <span class="text-danger">{{ $errors->first('title') }}</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Discount (ETB)</label>
                                    <input type="number" step="0.01" min="0" name="discount_amount" class="form-control" value="0">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Due Date</label>
                                    <input type="date" name="due_date" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-success pull-right"><i class="fa fa-bolt"></i> Generate Class Invoices</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-md-6">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Create Individual Student Invoice</h3></div>
                <form novalidate class="validate-form" action="{{ route('fees.invoices_store') }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Enrolled Student <span class="text-danger">*</span></label>
                            <select name="registration_id" class="form-control select2" required>
                                <option value="">Select active registration</option>
                                @foreach($registrations as $reg)
                                    <option value="{{ $reg->id }}">
                                        {{ $reg->regi_no }} — {{ optional($reg->student)->name }} ({{ optional($reg->class)->name }} {{ optional($reg->section)->name }})
                                    </option>
                                @endforeach
                            </select>
                            <span class="text-danger">{{ $errors->first('registration_id') }}</span>
                        </div>
                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label>Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" required placeholder="e.g. Lab & Exam Fee">
                                    <span class="text-danger">{{ $errors->first('title') }}</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Category</label>
                                    {!! Form::select('fee_category_id', ['' => 'Optional'] + $categories->toArray(), null, ['class' => 'form-control']) !!}
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Amount (ETB) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0.01" name="subtotal" class="form-control" required>
                                    <span class="text-danger">{{ $errors->first('subtotal') }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Discount (ETB)</label>
                                    <input type="number" step="0.01" min="0" name="discount_amount" class="form-control" value="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Due Date</label>
                                    <input type="date" name="due_date" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Notes</label>
                                    <input type="text" name="notes" class="form-control" maxlength="500">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-info pull-right"><i class="fa fa-plus-circle"></i> Create Invoice</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">Student Invoices</h3>
            <div class="pull-right">
                <form method="POST" action="{{ route('fees.send_reminders') }}" class="form-inline" style="display:inline-block; margin-right:8px;" onsubmit="return confirm('Send due reminders for unpaid/partial invoices?');">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $selectedYear }}">
                    <input type="hidden" name="class_id" value="{{ $selectedClass }}">
                    <label style="font-weight:normal; margin-right:4px;">
                        <input type="checkbox" name="send_sms" value="1"> SMS
                    </label>
                    <button type="submit" class="btn btn-warning btn-sm"><i class="fa fa-bell"></i> Send Reminders</button>
                </form>
                <form method="GET" action="{{ route('fees.invoices') }}" class="form-inline" style="display:inline-block;">
                    {!! Form::select('academic_year_id', ['0' => 'All Years'] + $academicYears->toArray(), $selectedYear, ['class' => 'form-control input-sm']) !!}
                    {!! Form::select('class_id', ['0' => 'All Grades'] + $classes->toArray(), $selectedClass, ['class' => 'form-control input-sm']) !!}
                    {!! Form::select('status', ['' => 'All Statuses', 'UNPAID' => 'UNPAID', 'PARTIAL' => 'PARTIAL', 'PAID' => 'PAID', 'WAIVED' => 'WAIVED'], $selectedStatus, ['class' => 'form-control input-sm']) !!}
                    <input type="text" name="search" value="{{ $search }}" class="form-control input-sm" placeholder="Student / Regi / Invoice">
                    <button type="submit" class="btn btn-default btn-sm">Filter</button>
                </form>
            </div>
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
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                        <tr>
                            <td><code>{{ $inv->invoice_no }}</code></td>
                            <td>{{ optional($inv->student)->name }}</td>
                            <td>{{ optional($inv->registration)->regi_no }}</td>
                            <td>{{ optional($inv->classInfo)->name }}</td>
                            <td>{{ $inv->title }}</td>
                            <td>{{ number_format($inv->net_amount, 2) }}</td>
                            <td>{{ number_format($inv->paid_amount, 2) }}</td>
                            <td><strong>{{ number_format($inv->balance, 2) }}</strong></td>
                            <td>
                                <span class="label label-{{ $inv->status === 'PAID' ? 'success' : ($inv->status === 'PARTIAL' ? 'warning' : ($inv->status === 'WAIVED' ? 'info' : 'danger')) }}">
                                    {{ $inv->status }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('fees.invoice_show', $inv->id) }}" class="btn btn-primary btn-xs">
                                    <i class="fa fa-money"></i> Collect / View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted">No invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="text-right">{{ $invoices->appends(request()->query())->links() }}</div>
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
