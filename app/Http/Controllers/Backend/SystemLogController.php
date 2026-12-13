<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\SystemAuditLog;

class SystemLogController extends Controller
{
    public function index()
    {
        $logs = SystemAuditLog::with('actor')
            ->latest()
            ->paginate(50);

        return view('backend.system_log.audit', compact('logs'));
    }
}
