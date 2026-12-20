@extends('backend.layouts.master')

@section('pageTitle') @lang('backend.work_outside') @endsection

@section('pageContent')
    <section class="content-header">
        <h1>
            @lang('backend.work_outside')
            <small>Official Field Work, Training &amp; Zone/Woreda Duty</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ URL::route('user.dashboard') }}"><i class="fa fa-dashboard"></i> @lang('backend.dashboard')</a></li>
            <li class="active">@lang('backend.work_outside')</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="box box-info">
                    <div class="box-header border">
                        <h3 class="box-title">Filters</h3>
                        @can('hrm.work_outside.create')
                            <div class="box-tools pull-right">
                                <a class="btn btn-info btn-sm" href="{{ URL::route('hrm.work_outside.create') }}">
                                    <i class="fa fa-plus-circle"></i> Add New
                                </a>
                            </div>
                        @endcan
                    </div>
                    <div class="box-body">
                        <form action="{{ URL::route('hrm.work_outside.index') }}" method="get" class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Employee</label>
                                    {!! Form::select('employee_id', $employees, $employeeId, ['class' => 'form-control select2']) !!}
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Duty Type</label>
                                    {!! Form::select('duty_type', array_merge(['' => 'All'], $dutyTypes), $dutyType, ['class' => 'form-control select2']) !!}
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group has-feedback">
                                    <label>Date</label>
                                    <input type="text" class="form-control date_picker_with_clear" name="work_date" placeholder="DD/MM/YYYY" value="{{ $workDate }}">
                                    <span class="fa fa-calendar form-control-feedback"></span>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Status</label>
                                    {!! Form::select('status', [0 => 'All', 1 => 'Pending', 2 => 'Approved', 3 => 'Rejected'], $status, ['class' => 'form-control select2']) !!}
                                </div>
                            </div>
                            <div class="col-md-2" style="padding-top: 25px;">
                                <button class="btn btn-info btn-sm" type="submit"><i class="fa fa-list"></i> Get List</button>
                            </div>
                        </form>

                        <div class="table-responsive" style="margin-top: 15px;">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th width="4%">#</th>
                                        <th width="16%">Employee</th>
                                        <th width="18%">Duty Type</th>
                                        <th width="16%">Date (G.C. / E.C.)</th>
                                        <th width="13%">Destination</th>
                                        <th width="16%">Purpose</th>
                                        <th width="5%">Letter</th>
                                        <th width="6%">Status</th>
                                        <th width="6%">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($records as $record)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ optional($record->employee)->name ?: '—' }}</td>
                                            <td>{{ $dutyTypes[$record->duty_type] ?? $record->duty_type }}</td>
                                            <td>
                                                {{ \App\Http\Helpers\CalendarHelper::formatDual($record->work_date) }}
                                                @if($record->end_date && $record->end_date->ne($record->work_date))
                                                    <br><small class="text-muted">to {{ \App\Http\Helpers\CalendarHelper::formatDual($record->end_date) }}</small>
                                                @endif
                                            </td>
                                            <td>{{ $record->destination }}</td>
                                            <td>{{ $record->purpose }}</td>
                                            <td>
                                                @if($record->document)
                                                    <a target="_blank" href="{{ asset('storage/work_outside/' . $record->document) }}" class="btn btn-link btn-xs">
                                                        <i class="fa fa-download"></i>
                                                    </a>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>
                                                @if($record->status === \App\WorkOutside::STATUS_PENDING)
                                                    <span class="badge bg-yellow">Pending</span>
                                                @elseif($record->status === \App\WorkOutside::STATUS_APPROVED)
                                                    <span class="badge bg-green">Approved</span>
                                                @else
                                                    <span class="badge bg-red">Rejected</span>
                                                @endif
                                            </td>
                                            <td style="white-space: nowrap;">
                                                @if($record->status === \App\WorkOutside::STATUS_PENDING)
                                                    @can('hrm.work_outside.status')
                                                        <form method="POST" action="{{ URL::route('hrm.work_outside.status', $record->id) }}" style="display:inline-block;">
                                                            @csrf
                                                            <input type="hidden" name="status" value="2">
                                                            <button type="submit" class="btn btn-success btn-xs" title="Approve">
                                                                <i class="fa fa-check"></i>
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="{{ URL::route('hrm.work_outside.status', $record->id) }}" style="display:inline-block;">
                                                            @csrf
                                                            <input type="hidden" name="status" value="3">
                                                            <button type="submit" class="btn btn-warning btn-xs" title="Reject">
                                                                <i class="fa fa-times"></i>
                                                            </button>
                                                        </form>
                                                    @endcan
                                                @endif
                                                @can('hrm.work_outside.destroy')
                                                    <form method="POST" action="{{ URL::route('hrm.work_outside.destroy', $record->id) }}" style="display:inline-block;">
                                                        @csrf
                                                        <button type="submit" class="btn btn-danger btn-xs" title="Delete">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center text-muted">No work outside records found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $records->appends(request()->query())->links() }}
                    </div>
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
