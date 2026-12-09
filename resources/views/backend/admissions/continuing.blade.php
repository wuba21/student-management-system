@extends('backend.layouts.master')

@section('pageTitle') Continuing Student Enrollment @endsection

@section('pageContent')
    <section class="content-header">
        <h1>Continuing Student Enrollment</h1>
    </section>
    <section class="content">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="box box-primary">
                    <div class="box-body">
                        <p>Student ID: <strong>{{ $student->student_code }}</strong></p>
                        <p>Current academic year: <strong>{{ $academicYear->title }}</strong></p>
                        <p>Submit using this account. The system checks your active status, previous enrollment, final result, grade sequence, and duplicate enrollment.</p>
                        <form method="post" action="{{ route('admissions.continuing_submit') }}">
                            @csrf
                            <div class="form-group">
                                <label>Requested next grade</label>
                                <select class="form-control" name="target_grade" required>
                                    <option value="">Select grade</option>
                                    @foreach([9, 10, 11, 12] as $grade)
                                        <option value="{{ $grade }}" {{ old('target_grade') == $grade ? 'selected' : '' }}>Grade {{ $grade }}</option>
                                    @endforeach
                                </select>
                                <span class="help-block">A regular enrollment can only advance one grade. Grade 9 is available only for special Registrar-approved readmission.</span>
                                <span class="text-danger">{{ $errors->first('target_grade') }}</span>
                            </div>
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="request_readmission" value="1" {{ old('request_readmission') ? 'checked' : '' }}>
                                    Request special readmission review if my prior record is expired or missing
                                </label>
                            </div>
                            <div class="form-group">
                                <label>Readmission reason (required for special review)</label>
                                <textarea class="form-control" name="readmission_reason" maxlength="1000">{{ old('readmission_reason') }}</textarea>
                                <span class="text-danger">{{ $errors->first('readmission_reason') }}</span>
                            </div>
                            <button class="btn btn-primary" type="submit">Check eligibility and request enrollment</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
