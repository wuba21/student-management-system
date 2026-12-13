@extends('backend.layouts.master')

@section('pageTitle') Transfer &amp; Clearance Certificates @endsection

@section('pageContent')
<section class="content-header">
    <h1>Transfer &amp; Clearance Certificates <small>Automated Fee &amp; Library Clearance Check</small></h1>
</section>
<section class="content">
    <div class="row">
        <div class="col-md-4">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Issue Clearance Certificate</h3></div>
                <form novalidate class="validate-form" action="{{ route('documents.clearance_issue') }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Student Registration <span class="text-danger">*</span></label>
                            <select name="registration_id" class="form-control select2" required>
                                <option value="">Select active registration</option>
                                @foreach($registrations as $reg)
                                    <option value="{{ $reg->id }}">{{ $reg->regi_no }} — {{ optional($reg->student)->name }} ({{ optional($reg->class)->name }})</option>
                                @endforeach
                            </select>
                            <span class="text-danger">{{ $errors->first('registration_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Clearance Type <span class="text-danger">*</span></label>
                            {!! Form::select('clearance_type', ['TRANSFER' => 'Transfer to Another School', 'GRADUATION' => 'Grade 12 Completion / Graduation', 'WITHDRAWAL' => 'Withdrawal'], 'TRANSFER', ['class' => 'form-control', 'required' => true]) !!}
                            <span class="text-danger">{{ $errors->first('clearance_type') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Destination School (if transferring)</label>
                            <input type="text" name="destination_school" class="form-control" maxlength="200">
                        </div>
                        <div class="form-group">
                            <label>Reason / Remarks</label>
                            <input type="text" name="reason" class="form-control" maxlength="300">
                        </div>
                        <div class="form-group">
                            <label>Issue Date <span class="text-danger">*</span></label>
                            <input type="date" name="issued_date" value="{{ now()->format('Y-m-d') }}" class="form-control" required>
                            <span class="text-danger">{{ $errors->first('issued_date') }}</span>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-info pull-right"><i class="fa fa-certificate"></i> Check &amp; Issue</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Clearance Records</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Clearance #</th>
                                <th>Student</th>
                                <th>Type</th>
                                <th>Fees</th>
                                <th>Library</th>
                                <th>Status</th>
                                <th>Print</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clearances as $clr)
                                <tr>
                                    <td><code>{{ $clr->clearance_no }}</code></td>
                                    <td>{{ optional($clr->student)->name }}</td>
                                    <td>{{ $clr->clearance_type }}</td>
                                    <td>{!! $clr->fee_cleared ? '<span class="label label-success">Cleared</span>' : '<span class="label label-danger">Unpaid Balance</span>' !!}</td>
                                    <td>{!! $clr->library_cleared ? '<span class="label label-success">Cleared</span>' : '<span class="label label-danger">Unreturned Book</span>' !!}</td>
                                    <td><span class="label label-{{ $clr->status === 'ISSUED' ? 'success' : 'warning' }}">{{ $clr->status }}</span></td>
                                    <td>
                                        <a href="{{ route('documents.clearance_print', $clr->id) }}" target="_blank" class="btn btn-default btn-xs">
                                            <i class="fa fa-print"></i> Print
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">No clearance certificates created yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="text-right">{{ $clearances->links() }}</div>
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
