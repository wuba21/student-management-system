<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\SystemAuditLog;
use Illuminate\Http\Request;

class SystemLogController extends Controller
{
    public function index(Request $request)
    {
        $category = (string) $request->query('category', 'all');
        $search = trim((string) $request->query('search', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $query = SystemAuditLog::with('actor')->latest();

        if ($category === 'errors') {
            $query->where(function ($q) {
                $q->where('action', 'like', 'system.%')
                    ->orWhere('action', 'like', '%_failed')
                    ->orWhere('action', 'like', '%_locked');
            });
        } elseif ($category === 'auth') {
            $query->where('action', 'like', 'auth.%');
        } elseif ($category === 'changes') {
            $query->where(function ($q) {
                $q->where('action', 'like', '%.created')
                    ->orWhere('action', 'like', '%.updated')
                    ->orWhere('action', 'like', '%.deleted')
                    ->orWhere('action', 'like', '%.restored');
            });
        } elseif ($category === 'operations') {
            $query->where(function ($q) {
                $q->where('action', 'like', 'fees.%')
                    ->orWhere('action', 'like', 'payroll.%')
                    ->orWhere('action', 'like', 'admissions.%')
                    ->orWhere('action', 'like', 'database_backup.%')
                    ->orWhere('action', 'like', 'role.%')
                    ->orWhere('action', 'like', 'user.%');
            });
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', '%'.$search.'%')
                    ->orWhere('subject_type', 'like', '%'.$search.'%')
                    ->orWhere('ip_address', 'like', '%'.$search.'%')
                    ->orWhere('metadata', 'like', '%'.$search.'%')
                    ->orWhereHas('actor', function ($aq) use ($search) {
                        $aq->where('name', 'like', '%'.$search.'%')
                            ->orWhere('username', 'like', '%'.$search.'%');
                    });
            });
        }

        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $logs = $query->paginate(50)->appends($request->query());

        return view('backend.system_log.audit', compact('logs', 'category', 'search', 'dateFrom', 'dateTo'));
    }
}
