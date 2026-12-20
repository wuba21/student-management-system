@extends('backend.layouts.master')

@section('pageTitle') @lang('backend.staff_id_cards') @endsection

@section('pageContent')
<section class="content-header">
    <h1>
        @lang('backend.staff_id_cards')
        <small>Print Individual, Selected, or Bulk Staff &amp; Teacher ID Cards</small>
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ URL::route('user.dashboard') }}"><i class="fa fa-dashboard"></i> @lang('backend.dashboard')</a></li>
        <li class="active">@lang('backend.staff_id_cards')</li>
    </ol>
</section>

<section class="content">
    <div class="box box-default">
        <div class="box-body">
            <form method="GET" action="{{ route('documents.employee_id_cards') }}" class="form-inline">
                <label>Role / Department:</label>
                {!! Form::select('role_id', ['0' => 'All Staff & Teachers'] + $roles->toArray(), $selectedRole, ['class' => 'form-control', 'onchange' => 'this.form.submit()']) !!}
                <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Filter</button>

                @if($employees->isNotEmpty())
                    <div class="pull-right">
                        <button type="button" id="printSelectedStaffBtn" class="btn btn-info" disabled>
                            <i class="fa fa-check-square-o"></i> Print Selected (<span id="selectedStaffIdCount">0</span>)
                        </button>
                        <a href="{{ route('documents.employee_id_cards_print', ['role_id' => $selectedRole]) }}" target="_blank" class="btn btn-success">
                            <i class="fa fa-print"></i> Print All ({{ $employees->count() }}) Staff IDs
                        </a>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <div class="box box-primary">
        <form id="selectedStaffIdCardsForm" method="GET" action="{{ route('documents.employee_id_cards_print') }}" target="_blank">
            <input type="hidden" name="role_id" value="{{ $selectedRole }}">
            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th width="4%">
                                @if($employees->isNotEmpty())
                                    <input type="checkbox" id="selectAllStaffIdCards" title="Select or Deselect All">
                                @endif
                            </th>
                            <th width="7%">Photo</th>
                            <th width="14%">Staff ID No.</th>
                            <th width="25%">Full Name</th>
                            <th width="18%">Role / Designation</th>
                            <th width="12%">Shift</th>
                            <th width="12%">Phone</th>
                            <th width="8%">Print</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employees as $emp)
                            <tr>
                                <td>
                                    <input type="checkbox" class="staff-id-checkbox" name="employee_ids[]" value="{{ $emp->id }}">
                                </td>
                                <td>
                                    <img src="@if($emp->photo){{ asset('storage/employee/'.$emp->photo) }}@else{{ asset('images/avatar.jpg') }}@endif"
                                         alt="Photo" style="width:36px;height:36px;object-fit:cover;border-radius:4px;">
                                </td>
                                <td><code>{{ $emp->id_card ?: 'STAFF-'.str_pad((string)$emp->id, 4, '0', STR_PAD_LEFT) }}</code></td>
                                <td>{{ $emp->name }}</td>
                                <td>{{ optional($emp->role)->name ?: $emp->designation ?: 'Staff' }}</td>
                                <td>{{ $emp->shift }}</td>
                                <td>{{ $emp->phone_no }}</td>
                                <td>
                                    <a href="{{ route('documents.employee_id_cards_print', ['employee_ids' => [$emp->id]]) }}"
                                       target="_blank" class="btn btn-xs btn-default" title="Print this staff ID card">
                                        <i class="fa fa-id-card-o"></i> Print
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">No active staff or teacher records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>
    </div>
</section>
@endsection

@section('extraScript')
<script type="text/javascript">
    $(document).ready(function () {
        function syncStaffSelection() {
            var checked = $('.staff-id-checkbox:checked').length;
            $('#selectedStaffIdCount').text(checked);
            $('#printSelectedStaffBtn').prop('disabled', checked === 0);
        }

        $('#selectAllStaffIdCards').on('change', function () {
            $('.staff-id-checkbox').prop('checked', $(this).is(':checked'));
            syncStaffSelection();
        });

        $('.staff-id-checkbox').on('change', syncStaffSelection);

        $('#printSelectedStaffBtn').on('click', function () {
            if ($('.staff-id-checkbox:checked').length > 0) {
                $('#selectedStaffIdCardsForm').submit();
            }
        });
    });
</script>
@endsection
