@extends('backend.layouts.master')

@section('pageTitle') Activity / Audit Logs @endsection

@section('pageContent')
    <section class="content-header">
        <h1>Activity / Audit Logs <small>System Activity, Data Changes &amp; Failures</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{ route('user.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
            <li class="active">Activity / Audit Logs</li>
        </ol>
    </section>
    <section class="content">
        <div class="box box-default">
            <div class="box-body">
                <form method="GET" action="{{ route('system_log.audit') }}" class="form-inline">
                    <div class="form-group" style="margin-right:8px;">
                        <label>Category:</label>
                        <select name="category" class="form-control input-sm" onchange="this.form.submit()">
                            <option value="all" {{ ($category ?? 'all') === 'all' ? 'selected' : '' }}>All Activity</option>
                            <option value="errors" {{ ($category ?? '') === 'errors' ? 'selected' : '' }}>System Failures &amp; Security Alerts</option>
                            <option value="auth" {{ ($category ?? '') === 'auth' ? 'selected' : '' }}>Login / Logout / 2FA</option>
                            <option value="changes" {{ ($category ?? '') === 'changes' ? 'selected' : '' }}>Data Changes (Create/Update/Delete)</option>
                            <option value="operations" {{ ($category ?? '') === 'operations' ? 'selected' : '' }}>Operations (Fees, Payroll, Admissions, Backups)</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="text" name="search" value="{{ $search ?? '' }}" class="form-control input-sm" placeholder="Search action, user, IP, error...">
                    </div>
                    <div class="form-group" style="margin-right:8px;">
                        <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" class="form-control input-sm" title="From date">
                        <span>to</span>
                        <input type="date" name="date_to" value="{{ $dateTo ?? '' }}" class="form-control input-sm" title="To date">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-filter"></i> Filter</button>
                    <a href="{{ route('system_log.audit') }}" class="btn btn-default btn-sm">Reset</a>
                </form>
            </div>
        </div>

        <div class="box box-info">
            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped table-hover">
                    <thead>
                    <tr>
                        <th width="14%">When</th>
                        <th width="15%">Who</th>
                        <th width="18%">Action</th>
                        <th width="14%">Record</th>
                        <th width="11%">IP Address</th>
                        <th width="28%">Summary &amp; Details</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($logs as $log)
                        @php
                            $action = (string) $log->action;
                            $badge = 'info';
                            if (str_starts_with($action, 'system.') || str_contains($action, 'failed') || str_contains($action, 'locked') || str_ends_with($action, '.deleted')) {
                                $badge = 'danger';
                            } elseif (str_ends_with($action, '.created') || str_contains($action, 'approved') || str_contains($action, 'succeeded') || str_contains($action, 'settled')) {
                                $badge = 'success';
                            } elseif (str_ends_with($action, '.updated') || str_contains($action, 'rejected') || str_contains($action, 'disabled')) {
                                $badge = 'warning';
                            }
                            $meta = is_array($log->metadata) ? $log->metadata : [];
                            $summaryText = $meta['message'] ?? (isset($meta['fields']) ? 'Fields: '.implode(', ', (array) $meta['fields']) : (json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '—'));
                            if ($summaryText === '[]' || $summaryText === '{}') {
                                $summaryText = '—';
                            }
                        @endphp
                        <tr>
                            <td><small>{{ $log->created_at }}</small></td>
                            <td>{{ optional($log->actor)->name ?: ($log->actor_id ? 'Deleted user #'.$log->actor_id : 'System / Guest') }}</td>
                            <td><span class="label label-{{ $badge }}">{{ $log->action }}</span></td>
                            <td>{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '—' }}</td>
                            <td><code>{{ $log->ip_address ?: '—' }}</code></td>
                            <td>
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                    <span style="word-break:break-word;">{{ \Illuminate\Support\Str::limit($summaryText, 110) }}</span>
                                    @if(!empty($meta) || $log->user_agent)
                                        <button type="button"
                                                class="btn btn-xs btn-default view-audit-detail"
                                                data-action="{{ $log->action }}"
                                                data-when="{{ $log->created_at }}"
                                                data-actor="{{ optional($log->actor)->name ?: 'System / Guest' }}"
                                                data-ip="{{ $log->ip_address ?: '—' }}"
                                                data-ua="{{ $log->user_agent ?: '—' }}"
                                                data-meta="{{ json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}">
                                            <i class="fa fa-search-plus"></i> Details
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No audit activity matched your filter.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                {{ $logs->links() }}
            </div>
        </div>
    </section>

    <div class="modal fade" id="auditDetailModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-info-circle"></i> Audit Event Details: <code id="modalAuditAction"></code></h4>
                </div>
                <div class="modal-body">
                    <p>
                        <strong>When:</strong> <span id="modalAuditWhen"></span> &nbsp;|&nbsp;
                        <strong>Who:</strong> <span id="modalAuditActor"></span> &nbsp;|&nbsp;
                        <strong>IP:</strong> <code id="modalAuditIp"></code>
                    </p>
                    <p><strong>User Agent / Context:</strong> <small id="modalAuditUa" class="text-muted"></small></p>
                    <pre id="modalAuditMeta" style="max-height:380px; overflow:auto; background:#0f172a; color:#e2e8f0; padding:12px; border-radius:4px;"></pre>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('extraScript')
<script type="text/javascript">
    $(document).ready(function () {
        $('.view-audit-detail').on('click', function () {
            $('#modalAuditAction').text($(this).data('action'));
            $('#modalAuditWhen').text($(this).data('when'));
            $('#modalAuditActor').text($(this).data('actor'));
            $('#modalAuditIp').text($(this).data('ip'));
            $('#modalAuditUa').text($(this).data('ua'));
            $('#modalAuditMeta').text($(this).attr('data-meta') || '{}');
            $('#auditDetailModal').modal('show');
        });
    });
</script>
@endsection
