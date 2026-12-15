<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\Registration;
use App\Services\AuditLogger;
use App\User;
use Illuminate\Http\Request;

class OperationalExportController extends Controller
{
    public function studentsCsv(Request $request, AuditLogger $auditLogger)
    {
        $rows = $this->studentRows($request);
        $auditLogger->record('export.students.csv', null, $this->studentFilters($request));

        return $this->csvDownload(
            'students-'.now()->format('Ymd-His').'.csv',
            ['Registration number', 'Roll number', 'ID card', 'Name', 'Phone', 'Email', 'Status'],
            $rows
        );
    }

    public function studentsPrint(Request $request, AuditLogger $auditLogger)
    {
        $rows = $this->studentRows($request);
        $auditLogger->record('export.students.print', null, $this->studentFilters($request));

        return view('backend.exports.print', [
            'title' => 'Student List',
            'headings' => ['Registration number', 'Roll number', 'ID card', 'Name', 'Phone', 'Email', 'Status'],
            'rows' => $rows,
        ]);
    }

    public function usersCsv(Request $request, AuditLogger $auditLogger)
    {
        abort_unless(auth()->user()->can('user.index'), 403);
        $roleFilter = trim((string) $request->query('role', ''));
        $rows = $this->userRows($roleFilter);
        $auditLogger->record('export.users.csv', null, ['role' => $roleFilter]);

        return $this->csvDownload(
            'users-'.now()->format('Ymd-His').'.csv',
            ['Name', 'Username', 'Email', 'Phone', 'Role', 'Status'],
            $rows
        );
    }

    public function usersPrint(Request $request, AuditLogger $auditLogger)
    {
        abort_unless(auth()->user()->can('user.index'), 403);
        $roleFilter = trim((string) $request->query('role', ''));
        $rows = $this->userRows($roleFilter);
        $auditLogger->record('export.users.print', null, ['role' => $roleFilter]);

        return view('backend.exports.print', [
            'title' => 'User List',
            'headings' => ['Name', 'Username', 'Email', 'Phone', 'Role', 'Status'],
            'rows' => $rows,
        ]);
    }

    private function studentRows(Request $request): array
    {
        abort_unless(auth()->user()->can('student.index'), 403);

        $filters = $this->studentFilters($request);

        $academicYear = $filters['academic_year'];
        if (AppHelper::getInstituteCategory() !== 'college') {
            $settings = AppHelper::getAppSettings();
            if (!isset($settings['academic_year']) || (int) $settings['academic_year'] < 1) {
                if ($filters['class']) {
                    abort(422, 'The academic year has not been configured.');
                }

                return [];
            }
            $academicYear = $settings['academic_year'];
        }

        return Registration::when($filters['class'], function ($query) use ($filters) {
                $query->where('class_id', $filters['class']);
            })
            ->when($academicYear, function ($query) use ($academicYear) {
                $query->where('academic_year_id', $academicYear);
            })
            ->where('status', $filters['status'])
            ->section($filters['section'])
            ->whereHas('student')
            ->with('student')
            ->orderBy('student_id', 'asc')
            ->get()
            ->map(function ($registration) {
                $student = $registration->student;

                return [
                    $registration->regi_no,
                    $registration->roll_no,
                    $registration->card_no,
                    optional($student)->name,
                    optional($student)->phone_no,
                    optional($student)->email,
                    $registration->status ? 'Active' : 'Inactive',
                ];
            })
            ->all();
    }

    private function studentFilters(Request $request): array
    {
        return [
            'class' => $request->query('class', 0),
            'section' => $request->query('section', 0),
            'academic_year' => $request->query('academic_year', 0),
            'status' => $request->query('status', '1'),
        ];
    }

    private function userRows(string $roleFilter = ''): array
    {
        return User::nonAdminWithRole($roleFilter)
            ->select('users.name', 'users.username', 'users.email', 'users.phone_no', 'roles.name as role', 'users.status')
            ->get()
            ->map(function ($user) {
                return [
                    $user->name,
                    $user->username,
                    $user->email,
                    $user->phone_no,
                    $user->role,
                    $user->status ? 'Active' : 'Inactive',
                ];
            })
            ->all();
    }

    private function csvDownload(string $filename, array $headings, array $rows)
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headings);

            foreach ($rows as $row) {
                fputcsv($output, array_map([$this, 'safeSpreadsheetCell'], $row));
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeSpreadsheetCell($value): string
    {
        $value = (string) ($value ?? '');
        if (preg_match('/^\s*[=+\-@]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
