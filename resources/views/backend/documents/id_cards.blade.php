@extends('backend.layouts.master')

@section('pageTitle') @lang('backend.student_id_cards') @endsection

@section('pageContent')
<section class="content-header">
    <h1>
        @lang('backend.student_id_cards')
        <small>Print Individual, Selected, or Bulk Class ID Cards</small>
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ URL::route('user.dashboard') }}"><i class="fa fa-dashboard"></i> @lang('backend.dashboard')</a></li>
        <li class="active">@lang('backend.student_id_cards')</li>
    </ol>
</section>

<section class="content">
    <div class="box box-default">
        <div class="box-body">
            <form method="GET" action="{{ route('documents.id_cards') }}" class="form-inline">
                <label>Academic Year:</label>
                {!! Form::select('academic_year_id', ['0' => 'Select Year'] + $academicYears->toArray(), $selectedYear, ['class' => 'form-control', 'onchange' => 'this.form.submit()']) !!}
                <label>Grade:</label>
                {!! Form::select('class_id', ['0' => 'Select Grade'] + $classes->toArray(), $selectedClass, ['class' => 'form-control', 'onchange' => 'this.form.submit()']) !!}
                <label>Section:</label>
                {!! Form::select('section_id', ['0' => 'All Sections'] + $sections->toArray(), $selectedSection, ['class' => 'form-control', 'onchange' => 'this.form.submit()']) !!}
                <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Preview</button>

                @if($registrations->isNotEmpty())
                    <div class="pull-right">
                        <button type="button" id="printSelectedBtn" class="btn btn-info" disabled>
                            <i class="fa fa-check-square-o"></i> Print Selected (<span id="selectedIdCount">0</span>)
                        </button>
                        <a href="{{ route('documents.id_cards_print', ['academic_year_id' => $selectedYear, 'class_id' => $selectedClass, 'section_id' => $selectedSection]) }}" target="_blank" class="btn btn-success">
                            <i class="fa fa-print"></i> Print All ({{ $registrations->count() }}) ID Cards
                        </a>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <div class="box box-primary">
        <form id="selectedIdCardsForm" method="GET" action="{{ route('documents.id_cards_print') }}" target="_blank">
            <input type="hidden" name="academic_year_id" value="{{ $selectedYear }}">
            <input type="hidden" name="class_id" value="{{ $selectedClass }}">
            <input type="hidden" name="section_id" value="{{ $selectedSection }}">
            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th width="4%">
                                @if($registrations->isNotEmpty())
                                    <input type="checkbox" id="selectAllIdCards" title="Select or Deselect All">
                                @endif
                            </th>
                            <th width="7%">Photo</th>
                            <th width="14%">Student ID</th>
                            <th width="12%">Regi No</th>
                            <th width="8%">Roll</th>
                            <th width="25%">Student Name</th>
                            <th width="14%">Grade / Section</th>
                            <th width="8%">Year</th>
                            <th width="8%">Print</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registrations as $reg)
                            <tr>
                                <td>
                                    <input type="checkbox" class="id-card-checkbox" name="registration_ids[]" value="{{ $reg->id }}">
                                </td>
                                <td>
                                    <img src="@if(optional($reg->student)->photo){{ asset('storage/student/'.$reg->student->photo) }}@else{{ asset('images/avatar.jpg') }}@endif"
                                         alt="Photo" style="width:36px;height:36px;object-fit:cover;border-radius:4px;">
                                </td>
                                <td><code>{{ optional($reg->student)->student_code ?: '—' }}</code></td>
                                <td>{{ $reg->regi_no }}</td>
                                <td>{{ $reg->roll_no }}</td>
                                <td>{{ optional($reg->student)->name }}</td>
                                <td>{{ optional($reg->class)->name }} — {{ optional($reg->section)->name }}</td>
                                <td>{{ optional($reg->acYear)->title }}</td>
                                <td>
                                    <a href="{{ route('documents.id_cards_print', ['registration_ids' => [$reg->id]]) }}"
                                       target="_blank" class="btn btn-xs btn-default" title="Print this student's ID card">
                                        <i class="fa fa-id-card-o"></i> Print
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted">Select an academic year and grade to load students.</td></tr>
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
        if (typeof Generic !== 'undefined' && Generic.initCommonPageJS) {
            Generic.initCommonPageJS();
        }

        function updateSelectionUi() {
            var total = $('.id-card-checkbox').length;
            var checked = $('.id-card-checkbox:checked').length;
            $('#selectedIdCount').text(checked);
            $('#printSelectedBtn').prop('disabled', checked === 0);
            $('#selectAllIdCards').prop('checked', total > 0 && checked === total);
        }

        $('#selectAllIdCards').on('change', function () {
            $('.id-card-checkbox').prop('checked', $(this).is(':checked'));
            updateSelectionUi();
        });

        $('.id-card-checkbox').on('change', updateSelectionUi);

        $('#printSelectedBtn').on('click', function () {
            if ($('.id-card-checkbox:checked').length > 0) {
                $('#selectedIdCardsForm').submit();
            }
        });
    });
</script>
@endsection
