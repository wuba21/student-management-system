@extends('backend.layouts.master')

@section('pageTitle') Activity / Audit Logs @endsection

@section('pageContent')
    <section class="content-header">
        <h1>Activity / Audit Logs <small>System Log</small></h1>
    </section>
    <section class="content">
        <div class="box box-info">
            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                    <tr>
                        <th>When</th>
                        <th>Who</th>
                        <th>Action</th>
                        <th>Record</th>
                        <th>IP address</th>
                        <th>Details</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->created_at }}</td>
                            <td>{{ optional($log->actor)->name ?: ($log->actor_id ? 'Deleted user #'.$log->actor_id : 'System / guest') }}</td>
                            <td>{{ $log->action }}</td>
                            <td>{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '—' }}</td>
                            <td>{{ $log->ip_address ?: '—' }}</td>
                            <td>{{ json_encode($log->metadata, JSON_UNESCAPED_SLASHES) ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No audit activity has been recorded yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                {{ $logs->links() }}
            </div>
        </div>
    </section>
@endsection
