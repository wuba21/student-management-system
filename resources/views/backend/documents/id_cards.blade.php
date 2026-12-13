@extends('backend.layouts.master')

@section('pageTitle') Student ID Cards @endsection

@section('pageContent')
<section class="content-header">
    <h1>Bulk Student ID Cards</h1>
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
                <button type="submit" class="btn btn-primary">Preview</button>
                @if($registrations->isNotEmpty())
                    <a href="{{ route('documents.id_cards_print', ['academic_year_id' => $selectedYear, 'class_id' => $selectedClass, 'section_id' => $selectedSection]) }}" target="_blank" class="btn btn-success pull-right">
                        <i class="fa fa-print"></i> Print All ({{ $registrations->count() }}) ID Cards
                    </a>
                @endif
            </form>
        </div>
    </div>

    <div class="box box-primary">
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead><tr><th>Regi No</th><th>Roll</th><th>Student Name</th><th>Grade / Section</th><th>Year</th></tr></thead>
                <tbody>
                    @forelse($registrations as $reg)
                        <tr>
                            <td>{{ $reg->regi_no }}</td>
                            <td>{{ $reg->roll_no }}</td>
                            <td>{{ optional($reg->student)->name }}</td>
                            <td>{{ optional($reg->class)->name }} — {{ optional($reg->section)->name }}</td>
                            <td>{{ optional($reg->acYear)->title }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Select an academic year and grade to load students.</td></tr>
                    @endforelse
                </tbody>
            </table>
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
