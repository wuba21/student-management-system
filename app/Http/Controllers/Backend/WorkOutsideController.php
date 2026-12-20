<?php

namespace App\Http\Controllers\Backend;

use App\Employee;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\Services\AuditLogger;
use App\WorkOutside;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WorkOutsideController extends Controller
{
    public function index(Request $request)
    {
        $employeeId = (int) $request->query('employee_id', 0);
        $dutyType = trim((string) $request->query('duty_type', ''));
        $status = (int) $request->query('status', 0);
        $workDate = trim((string) $request->query('work_date', ''));

        $employees = Employee::where('status', AppHelper::ACTIVE)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->prepend('All', 0);

        $query = WorkOutside::with(['employee', 'approver'])
            ->orderBy('work_date', 'desc')
            ->orderBy('id', 'desc');

        if ($employeeId > 0) {
            $query->where('employee_id', $employeeId);
        }
        if ($dutyType !== '' && array_key_exists($dutyType, WorkOutside::DUTY_TYPES)) {
            $query->where('duty_type', $dutyType);
        }
        if (in_array($status, [WorkOutside::STATUS_PENDING, WorkOutside::STATUS_APPROVED, WorkOutside::STATUS_REJECTED], true)) {
            $query->where('status', $status);
        }
        if ($workDate !== '') {
            $parsed = $this->parseDate($workDate);
            if ($parsed) {
                $query->whereDate('work_date', $parsed->toDateString());
            }
        }

        $records = $query->paginate((int) config('app.max_record_per_page', 25));

        return view('backend.hrm.work_outside.list', [
            'records' => $records,
            'employees' => $employees,
            'employeeId' => $employeeId,
            'dutyType' => $dutyType,
            'dutyTypes' => WorkOutside::DUTY_TYPES,
            'status' => $status,
            'workDate' => $workDate,
        ]);
    }

    public function create()
    {
        $employees = Employee::where('status', AppHelper::ACTIVE)
            ->orderBy('name')
            ->pluck('name', 'id');

        return view('backend.hrm.work_outside.add', [
            'employees' => $employees,
            'dutyTypes' => WorkOutside::DUTY_TYPES,
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'work_date' => 'required|string|max:20',
            'end_date' => 'nullable|string|max:20',
            'duty_type' => 'required|in:' . implode(',', array_keys(WorkOutside::DUTY_TYPES)),
            'destination' => 'required|string|min:2|max:200',
            'purpose' => 'required|string|min:3|max:1000',
            'document' => 'nullable|mimes:jpeg,jpg,png,pdf,doc,docx|max:2048',
        ]);

        $startDate = $this->parseDate($data['work_date']);
        if (!$startDate) {
            return redirect()->back()->withErrors(['work_date' => 'Enter a valid start date.'])->withInput();
        }

        $endDate = null;
        if (!empty($data['end_date'])) {
            $endDate = $this->parseDate($data['end_date']);
            if (!$endDate) {
                return redirect()->back()->withErrors(['end_date' => 'Enter a valid end date.'])->withInput();
            }
            if ($endDate->lt($startDate)) {
                return redirect()->back()->withErrors(['end_date' => 'End date cannot be earlier than start date.'])->withInput();
            }
        }

        $fileName = null;
        if ($request->hasFile('document')) {
            $stored = $request->file('document')->store('public/work_outside');
            $fileName = basename($stored);
        }

        $record = WorkOutside::create([
            'employee_id' => (int) $data['employee_id'],
            'work_date' => $startDate->toDateString(),
            'end_date' => $endDate ? $endDate->toDateString() : null,
            'duty_type' => $data['duty_type'],
            'destination' => trim($data['destination']),
            'purpose' => trim($data['purpose']),
            'document' => $fileName,
            'status' => WorkOutside::STATUS_PENDING,
        ]);

        $auditLogger->record('hrm.work_outside.created', $record, [
            'employee_id' => $record->employee_id,
            'duty_type' => $record->duty_type,
        ]);

        return redirect()->route('hrm.work_outside.index')
            ->with('success', 'Work outside duty record added.');
    }

    public function updateStatus(Request $request, $id, AuditLogger $auditLogger)
    {
        $record = WorkOutside::findOrFail($id);
        $data = $request->validate([
            'status' => 'required|in:2,3',
        ]);

        $record->status = (int) $data['status'];
        $record->approved_by = auth()->id();
        $record->approved_at = now();
        $record->save();

        $auditLogger->record('hrm.work_outside.status_updated', $record, [
            'status' => $record->status,
        ]);

        return redirect()->route('hrm.work_outside.index')
            ->with('success', $record->status === WorkOutside::STATUS_APPROVED ? 'Work outside approved.' : 'Work outside rejected.');
    }

    public function destroy($id, AuditLogger $auditLogger)
    {
        $record = WorkOutside::findOrFail($id);
        if ($record->document) {
            Storage::delete('public/work_outside/' . $record->document);
        }
        $record->delete();

        $auditLogger->record('hrm.work_outside.deleted', $record);

        return redirect()->route('hrm.work_outside.index')
            ->with('success', 'Work outside record deleted.');
    }

    private function parseDate(string $value): ?Carbon
    {
        $trimmed = trim($value);
        foreach (['d/m/Y', 'Y-m-d'] as $format) {
            try {
                return Carbon::createFromFormat($format, $trimmed)->startOfDay();
            } catch (\Throwable $e) {
                // try next format
            }
        }

        return null;
    }
}
