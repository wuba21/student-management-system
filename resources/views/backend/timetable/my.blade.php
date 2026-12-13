@extends('backend.layouts.master')

@section('pageTitle') My Timetable @endsection

@section('pageContent')
<section class="content-header">
    <h1>{{ $heading }}</h1>
</section>
<section class="content">
    <div class="box box-primary">
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Period</th>
                        <th>Time</th>
                        <th>Subject</th>
                        <th>Class / Section or Teacher</th>
                        <th>Room</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td><strong>{{ $days[$entry->day_of_week] ?? $entry->day_of_week }}</strong></td>
                            <td>Period {{ $entry->period_number }}</td>
                            <td>{{ $entry->start_time }} - {{ $entry->end_time }}</td>
                            <td>{{ optional($entry->subject)->name }}</td>
                            <td>
                                @if($entry->teacher)
                                    {{ $entry->teacher->name }}
                                @else
                                    {{ optional($entry->classInfo)->name }} {{ optional($entry->section)->name ? '- '.$entry->section->name : '' }}
                                @endif
                            </td>
                            <td>{{ $entry->room ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No timetable periods assigned yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
