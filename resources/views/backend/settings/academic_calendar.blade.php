@extends('backend.layouts.master')

@section('pageTitle') @lang('backend.academic_calendar') @endsection

@section('pageContent')
    <section class="content-header">
        <h1>
            @lang('backend.academic_calendar')
            <small>Ethiopian MoE &amp; Dual E.C. / G.C. Schedule</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ URL::route('user.dashboard') }}"><i class="fa fa-dashboard"></i> @lang('backend.dashboard')</a></li>
            <li class="active">@lang('backend.academic_calendar')</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="box box-info">
                    <div class="box-header with-border">
                        <h3 class="box-title">Filter Academic Calendar</h3>
                        @if($canManage && $selectedYearId)
                            <div class="box-tools pull-right">
                                <form method="post" action="{{ URL::route('settings.academic_calendar_seed') }}" style="display:inline-block;">
                                    @csrf
                                    <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="fa fa-calendar-check-o"></i> Load Ethiopian Holidays &amp; MoE Semester Schedule
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                    <div class="box-body">
                        <form method="get" action="{{ URL::route('settings.academic_calendar') }}" class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Academic Year</label>
                                    <select name="academic_year_id" class="form-control select2">
                                        @foreach($academicYears as $year)
                                            <option value="{{ $year->id }}" @if((int) $selectedYearId === (int) $year->id) selected @endif>
                                                {{ $year->title }} ({{ $year->start_date->format('Y-m-d') }} - {{ $year->end_date->format('Y-m-d') }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Category</label>
                                    <select name="category" class="form-control select2">
                                        <option value="">All Categories</option>
                                        @foreach($categories as $key => $label)
                                            <option value="{{ $key }}" @if($selectedCategory === $key) selected @endif>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4" style="padding-top: 25px;">
                                <button type="submit" class="btn btn-info"><i class="fa fa-filter"></i> Filter</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @if($canManage)
            <div class="row">
                <div class="col-md-12">
                    <div class="box box-primary">
                        <div class="box-header with-border">
                            <h3 class="box-title">Add Holiday, Exam Period, or School Event</h3>
                        </div>
                        <form novalidate class="validate-form" method="post" action="{{ URL::route('settings.academic_calendar_store') }}">
                            @csrf
                            <div class="box-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Academic Year <span class="text-danger">*</span></label>
                                            <select name="academic_year_id" class="form-control select2" required>
                                                @foreach($academicYears as $year)
                                                    <option value="{{ $year->id }}" @if((int) old('academic_year_id', $selectedYearId) === (int) $year->id) selected @endif>
                                                        {{ $year->title }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <span class="text-danger">{{ $errors->first('academic_year_id') }}</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Category <span class="text-danger">*</span></label>
                                            <select name="category" class="form-control select2" required>
                                                @foreach($categories as $key => $label)
                                                    <option value="{{ $key }}" @if(old('category') === $key) selected @endif>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <span class="text-danger">{{ $errors->first('category') }}</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Title (English) <span class="text-danger">*</span></label>
                                            <input type="text" name="title" class="form-control" value="{{ old('title') }}" placeholder="e.g. Semester 1 Final Exam" required maxlength="200">
                                            <span class="text-danger">{{ $errors->first('title') }}</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Title (Amharic)</label>
                                            <input type="text" name="title_am" class="form-control" value="{{ old('title_am') }}" placeholder="ለምሳሌ፡ የ1ኛ ሴሚስተር ፈተና" maxlength="200">
                                            <span class="text-danger">{{ $errors->first('title_am') }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group has-feedback">
                                            <label>Start Date <span class="text-danger">*</span></label>
                                            <input type="text" name="event_date" class="form-control date_picker" value="{{ old('event_date') }}" placeholder="DD/MM/YYYY" required>
                                            <span class="fa fa-calendar form-control-feedback"></span>
                                            <span class="text-danger">{{ $errors->first('event_date') }}</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group has-feedback">
                                            <label>End Date (Optional)</label>
                                            <input type="text" name="end_date" class="form-control date_picker_with_clear" value="{{ old('end_date') }}" placeholder="DD/MM/YYYY">
                                            <span class="fa fa-calendar form-control-feedback"></span>
                                            <span class="text-danger">{{ $errors->first('end_date') }}</span>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Description</label>
                                            <input type="text" name="description" class="form-control" value="{{ old('description') }}" placeholder="Optional details for teachers &amp; parents" maxlength="1000">
                                        </div>
                                    </div>
                                    <div class="col-md-2" style="padding-top: 28px;">
                                        <label>
                                            <input type="checkbox" name="is_holiday" value="1" @if(old('is_holiday')) checked @endif> School Closed
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="box-footer">
                                <button type="submit" class="btn btn-primary pull-right"><i class="fa fa-plus-circle"></i> Add Calendar Entry</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        <div class="row">
            <div class="col-md-12">
                <div class="box box-success">
                    <div class="box-header with-border">
                        <h3 class="box-title">Calendar Schedule ({{ $events->count() }} entries)</h3>
                    </div>
                    <div class="box-body table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="22%">Date (G.C. / E.C.)</th>
                                    <th width="16%">Category</th>
                                    <th width="25%">Event / Holiday</th>
                                    <th width="10%">Status</th>
                                    <th width="17%">Notes</th>
                                    @if($canManage)
                                        <th width="5%">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($events as $event)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <strong>{{ \App\Http\Helpers\CalendarHelper::formatDual($event->event_date) }}</strong>
                                            @if($event->end_date && $event->end_date->ne($event->event_date))
                                                <br><small class="text-muted">to {{ \App\Http\Helpers\CalendarHelper::formatDual($event->end_date) }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="label {{ $event->category === 'PUBLIC_HOLIDAY' ? 'label-danger' : ($event->category === 'EXAM' ? 'label-warning' : ($event->category === 'SEMESTER' ? 'label-primary' : 'label-info')) }}">
                                                {{ $categories[$event->category] ?? $event->category }}
                                            </span>
                                        </td>
                                        <td>
                                            <strong>{{ $event->title }}</strong>
                                            @if($event->title_am)
                                                <br><span class="text-muted">{{ $event->title_am }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($event->is_holiday)
                                                <span class="badge bg-red">School Closed</span>
                                            @else
                                                <span class="badge bg-green">School Open</span>
                                            @endif
                                        </td>
                                        <td>{{ $event->description ?: '—' }}</td>
                                        @if($canManage)
                                            <td>
                                                <form method="post" action="{{ URL::route('settings.academic_calendar_destroy', $event->id) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-danger btn-xs" title="Delete">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canManage ? 7 : 6 }}" class="text-center text-muted">
                                            No calendar entries yet.
                                            @if($canManage)
                                                Use <strong>Load Ethiopian Holidays &amp; MoE Semester Schedule</strong> above or add a custom event.
                                            @endif
                                        </td>
                                    </tr>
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
            if (typeof Generic !== 'undefined' && Generic.initCommonPageJS) {
                Generic.initCommonPageJS();
            }
        });
    </script>
@endsection
