@extends('backend.layouts.master')

@section('pageTitle') Parent Portal @endsection

@section('pageContent')
<section class="content-header">
    <h1>Parent Portal <small>Student Progress, Attendance, Timetable &amp; Fees</small></h1>
</section>
<section class="content">
    @if($children->isEmpty())
        <div class="callout callout-warning">No students are currently linked to your parent account. Please contact the school Registrar/Administrator.</div>
    @else
        <div class="box box-default">
            <div class="box-body">
                <form method="GET" action="{{ route('parents.my_children') }}" class="form-inline">
                    <label>Select Child:</label>
                    <select name="student_id" class="form-control" onchange="this.form.submit()">
                        @foreach($children as $child)
                            <option value="{{ $child->id }}" {{ $selectedChild && $selectedChild->id === $child->id ? 'selected' : '' }}>
                                {{ $child->name }}{{ optional($child->pivot)->relationship ? ' (' . $child->pivot->relationship . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        @if($selectedChild && $registration)
        <div class="row">
            <div class="col-md-4">
                <div class="box box-primary">
                    <div class="box-header with-border"><h3 class="box-title">{{ $selectedChild->name }}</h3></div>
                    <div class="box-body">
                        <p><strong>Grade / Section:</strong> {{ optional($registration->class)->name }} — {{ optional($registration->section)->name }}</p>
                        <p><strong>Academic Year:</strong> {{ optional($registration->acYear)->title }}</p>
                        <p><strong>Regi No:</strong> {{ $registration->regi_no }} | <strong>Roll:</strong> {{ $registration->roll_no }}</p>
                        @if($attendanceSummary)
                            <p><strong>Attendance:</strong> <span class="label label-success">Present: {{ $attendanceSummary['present'] }}</span> <span class="label label-danger">Absent: {{ $attendanceSummary['absent'] }}</span></p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="box box-info">
                    <div class="box-header with-border"><h3 class="box-title">Published Exam Results</h3></div>
                    <div class="box-body table-responsive">
                        <table class="table table-bordered table-condensed">
                            <thead><tr><th>Exam</th><th>Total Marks</th><th>Grade</th><th>Point</th></tr></thead>
                            <tbody>
                                @forelse($results as $res)
                                    <tr>
                                        <td>{{ optional($res->exam)->name }}</td>
                                        <td>{{ $res->total_marks }}</td>
                                        <td><strong>{{ $res->grade }}</strong></td>
                                        <td>{{ $res->point }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted text-center">No published exam results yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="box box-warning">
                    <div class="box-header with-border"><h3 class="box-title">Fee Invoices (ETB)</h3></div>
                    <div class="box-body table-responsive">
                        <table class="table table-bordered table-condensed">
                            <thead><tr><th>Invoice</th><th>Title</th><th>Net (ETB)</th><th>Paid (ETB)</th><th>Balance</th><th>Status</th>@if(!empty($configuredGateways))<th>Pay Online</th>@endif</tr></thead>
                            <tbody>
                                @forelse($invoices as $inv)
                                    <tr>
                                        <td>{{ $inv->invoice_no }}</td>
                                        <td>{{ $inv->title }}</td>
                                        <td>{{ number_format($inv->net_amount, 2) }}</td>
                                        <td>{{ number_format($inv->paid_amount, 2) }}</td>
                                        <td><strong>{{ number_format($inv->balance, 2) }}</strong></td>
                                        <td><span class="label label-{{ $inv->status === 'PAID' ? 'success' : 'danger' }}">{{ $inv->status }}</span></td>
                                        @if(!empty($configuredGateways))
                                        <td>
                                            @if($inv->balance > 0)
                                                @foreach($configuredGateways as $gwKey => $gwLabel)
                                                    <form action="{{ route('fees.pay_online', $inv->id) }}" method="POST" style="display:inline-block;margin-bottom:2px;">
                                                        @csrf
                                                        <input type="hidden" name="gateway" value="{{ $gwKey }}">
                                                        <button type="submit" class="btn btn-primary btn-xs">Pay via {{ strtoupper($gwKey) }}</button>
                                                    </form>
                                                @endforeach
                                            @else
                                                <span class="text-muted">Settled</span>
                                            @endif
                                        </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ !empty($configuredGateways) ? 7 : 6 }}" class="text-muted text-center">No fee invoices recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="box box-success">
                    <div class="box-header with-border"><h3 class="box-title">Upcoming Homework &amp; Timetable</h3></div>
                    <div class="box-body">
                        <ul>
                            @forelse($assignments as $ass)
                                <li><strong>{{ optional($ass->subject)->name }}:</strong> {{ $ass->title }} (Due: {{ $ass->due_date ? $ass->due_date->format('Y-m-d') : '-' }})</li>
                            @empty
                                <li class="text-muted">No recent homework posted.</li>
                            @endforelse
                        </ul>
                        <hr>
                        @if($timetable->isNotEmpty())
                            <strong>Weekly Schedule ({{ $timetable->count() }} periods):</strong>
                            <ul class="list-unstyled">
                                @foreach($timetable->take(8) as $slot)
                                    <li>{{ \App\ClassTimetable::DAYS[$slot->day_of_week] ?? $slot->day_of_week }} P{{ $slot->period_number }} ({{ $slot->start_time }}): {{ optional($slot->subject)->name }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif
    @endif
</section>
@endsection
