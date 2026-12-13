@extends('backend.layouts.master')

@section('pageTitle') Database Backups @endsection

@section('pageContent')
    <section class="content-header">
        <h1>Database Backups <small>System Log</small></h1>
    </section>
    <section class="content">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">Backup Settings</h3>
            </div>
            <div class="box-body">
                <form method="POST" action="{{ route('system_log.backups.settings.update') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="retention_days">Keep backups for (days)</label>
                                <input class="form-control" id="retention_days" name="retention_days"
                                       type="number" min="1" max="3650"
                                       value="{{ old('retention_days', $settings->retention_days) }}">
                                <p class="help-block">Leave blank to keep backups indefinitely.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="backup_format">Backup format</label>
                                <select class="form-control" id="backup_format" name="format">
                                    <option value="zip" {{ old('format', $settings->format) === 'zip' ? 'selected' : '' }}>ZIP archive</option>
                                    <option value="driver_default" {{ old('format', $settings->format) === 'driver_default' ? 'selected' : '' }}>Uncompressed SQL / SQLite file</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Storage and contents</label>
                                <p class="form-control-static">Private local storage; entire database (all tables).</p>
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-default" type="submit">Save Backup Settings</button>
                </form>
            </div>
        </div>
        <div class="box box-info">
            <div class="box-header">
                <form method="POST" action="{{ route('system_log.backups.create') }}">
                    @csrf
                    <button class="btn btn-primary" type="submit"><i class="fa fa-download"></i> Create Backup</button>
                </form>
                <p class="help-block">A new secure backup is generated and stored for download. This does not restore or overwrite the live database.</p>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                    <tr><th>Created</th><th>Created by</th><th>Database</th><th>Format</th><th>File</th><th>Size</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                    @forelse($backups as $backup)
                        <tr>
                            <td>{{ $backup->created_at }}</td>
                            <td>{{ optional($backup->creator)->name ?: 'Deleted user' }}</td>
                            <td>{{ strtoupper($backup->driver) }}</td>
                            <td>{{ strtoupper(pathinfo($backup->filename, PATHINFO_EXTENSION)) }}</td>
                            <td>{{ $backup->filename }}</td>
                            <td>{{ number_format($backup->size / 1024, 1) }} KB</td>
                            <td>
                                <a class="btn btn-default btn-sm" href="{{ route('system_log.backups.download', $backup) }}"><i class="fa fa-download"></i> Download</a>
                                <form method="POST" action="{{ route('system_log.backups.delete', $backup) }}"
                                      style="display:inline" onsubmit="return confirm('Permanently delete this backup?')">
                                    @csrf
                                    <button class="btn btn-danger btn-sm" type="submit"><i class="fa fa-trash"></i> Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">No backups have been created yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                {{ $backups->links() }}
            </div>
        </div>
    </section>
@endsection
