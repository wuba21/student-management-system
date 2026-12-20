@extends('backend.layouts.master')

@section('pageTitle') Master Mark Roster &amp; Rank @endsection

@section('extraStyle')
<style>
    @media print {
        .main-sidebar, .main-header, .content-header, .no-print, .main-footer { display: none !important; }
        .content-wrapper { margin-left: 0 !important; background: #fff !important; }
        .box { border: none !important; box-shadow: none !important; }
        table { font-size: 11px !important; color: #000 !important; }
        th, td { padding: 4px !important; border-color: #333 !important; }
    }
    .roster-rank-1 { background-color: #fff8dc !important; font-weight: bold; }
</style>
@endsection

@section('pageContent')
<section class="content-header no-print">
    <h1>Master Mark Roster <small>Subject Matrix, Average &amp; Section Rank</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ URL::route('user.dashboard') }}"><i class="fa fa-dashboard"></i> @lang('backend.dashboard')</a></li>
        <li><a href="{{ URL::route('result.index') }}">Results</a></li>
        <li class="active">Master Roster</li>
    </ol>
</section>

<section class="content">
    <div class="box box-info no-print">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-filter"></i> Filter Roster</h3>
        </div>
        <div class="box-body">
            <form novalidate id="entryForm" action="{{ route('result.roster') }}" method="get">
                <div class="row">
                    @if(AppHelper::getInstituteCategory() == 'college')
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Academic Year <span class="text-danger">*</span></label>
                                {!! Form::select('academic_year_id', $academic_years, $acYear, ['placeholder' => 'Pick a year...', 'class' => 'form-control select2', 'required' => true]) !!}
                            </div>
                        </div>
                    @else
                        <input type="hidden" name="academic_year_id" value="{{ $acYear }}">
                    @endif
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Class / Grade <span class="text-danger">*</span></label>
                            {!! Form::select('class_id', $classes, $class_id ?: null, ['placeholder' => 'Pick a class...', 'class' => 'form-control select2', 'required' => true]) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Section (Optional)</label>
                            {!! Form::select('section_id', $sections, $section_id ?: null, ['placeholder' => 'All Sections', 'id' => 'section_id_select', 'class' => 'form-control select2']) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Exam <span class="text-danger">*</span></label>
                            {!! Form::select('exam_id', $exams, $exam_id ?: null, ['placeholder' => 'Pick an exam...', 'class' => 'form-control select2', 'required' => true]) !!}
                        </div>
                    </div>
                    <div class="col-md-3" style="padding-top:24px;">
                        <button type="submit" class="btn btn-info"><i class="fa fa-table"></i> Load Roster</button>
                        @if($roster && count($roster['rows']))
                            <button type="button" class="btn btn-default" onclick="window.print()"><i class="fa fa-print"></i> Print Roster</button>
                            @can('result.report_cards')
                                <a href="{{ route('result.report_cards', ['academic_year_id' => $acYear, 'class_id' => $class_id, 'section_id' => $section_id, 'exam_id' => $exam_id]) }}" target="_blank" class="btn btn-success">
                                    <i class="fa fa-file-text-o"></i> Bulk Report Cards
                                </a>
                            @endcan
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($roster)
        <div class="box box-primary">
            <div class="box-header with-border text-center">
                <h3 style="margin:4px 0; font-weight:700;">
                    {{ AppHelper::getAppSettings('institute_settings')['name'] ?? config('app.name') }}
                </h3>
                <p style="margin:2px 0;">
                    <strong>Master Mark Roster</strong> &mdash;
                    {{ $classes[$class_id] ?? 'Grade' }}
                    @if($section_id && isset($sections[$section_id])) | Section {{ $sections[$section_id] }} @endif
                    | {{ $exams[$exam_id] ?? 'Exam' }}
                    | {{ $academic_years[$acYear] ?? '' }}
                </p>
                <small class="text-muted">Generated: {{ \App\Http\Helpers\CalendarHelper::formatDual(now()) }}</small>
            </div>
            <div class="box-body">
                <div class="row" style="margin-bottom:12px;">
                    <div class="col-xs-3"><strong>Students:</strong> {{ $roster['summary']['student_count'] }}</div>
                    <div class="col-xs-3"><strong>Pass / Fail:</strong> <span class="text-success">{{ $roster['summary']['pass_count'] }}</span> / <span class="text-danger">{{ $roster['summary']['fail_count'] }}</span></div>
                    <div class="col-xs-3"><strong>Highest Total:</strong> {{ number_format($roster['summary']['highest_total'], 2) }}</div>
                    <div class="col-xs-3"><strong>Section Average:</strong> {{ number_format($roster['summary']['class_average'], 2) }}%</div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-condensed">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Regi No</th>
                                <th>Roll</th>
                                <th>Student Name</th>
                                @if(!$section_id)
                                    <th>Sec</th>
                                @endif
                                @foreach($roster['subjects'] as $subject)
                                    <th class="text-center" title="{{ $subject->name }}">{{ \Illuminate\Support\Str::limit($subject->name, 12) }}</th>
                                @endforeach
                                <th class="text-right">Total</th>
                                <th class="text-right">Avg %</th>
                                <th class="text-center">Grade</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($roster['rows'] as $row)
                                <tr class="{{ $row['rank'] === 1 ? 'roster-rank-1' : '' }}">
                                    <td><span class="label label-{{ $row['rank'] <= 3 ? 'success' : 'default' }}">{{ $row['ordinal_rank'] }}</span></td>
                                    <td>{{ $row['regi_no'] }}</td>
                                    <td>{{ $row['roll_no'] }}</td>
                                    <td>{{ $row['student_name'] }}</td>
                                    @if(!$section_id)
                                        <td>{{ $row['section_name'] }}</td>
                                    @endif
                                    @foreach($roster['subjects'] as $subject)
                                        @php $entry = $row['subjects'][$subject->id] ?? null; @endphp
                                        <td class="text-center">
                                            @if($entry && $entry['has_mark'])
                                                @if(!$entry['present'])
                                                    <span class="text-danger">AB</span>
                                                @else
                                                    <span class="{{ strtoupper((string)$entry['grade']) === 'F' ? 'text-danger text-bold' : '' }}">
                                                        {{ number_format($entry['marks'], 1) }}
                                                    </span>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="text-right"><strong>{{ number_format($row['total_marks'], 2) }}</strong></td>
                                    <td class="text-right">{{ number_format($row['average'], 2) }}</td>
                                    <td class="text-center">{{ $row['grade'] }}</td>
                                    <td class="text-center">
                                        <span class="label label-{{ $row['is_pass'] ? 'success' : 'danger' }}">
                                            {{ $row['is_pass'] ? 'PASS' : 'FAIL' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 8 + count($roster['subjects']) }}" class="text-center text-muted">
                                        No student records found for the selected criteria.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</section>
@endsection

@section('extraScript')
<script type="text/javascript">
    window.section_list_url = '{{ URL::Route("academic.section") }}';
    window.exam_list_url = '{{ URL::Route("exam.index") }}';
    $(document).ready(function () {
        if (typeof Academic !== 'undefined' && typeof Academic.resultInit === 'function') {
            Academic.resultInit();
        }
        Generic.initCommonPageJS();
    });
</script>
@endsection
