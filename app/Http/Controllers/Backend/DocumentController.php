<?php

namespace App\Http\Controllers\Backend;

use App\AcademicRecord;
use App\AcademicYear;
use App\BookIssue;
use App\Employee;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\IClass;
use App\Mark;
use App\Registration;
use App\Result;
use App\Role;
use App\Section;
use App\Services\AuditLogger;
use App\Student;
use App\StudentFeeInvoice;
use App\TransferClearance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DocumentController extends Controller
{
    public function idCards(Request $request)
    {
        $academicYears = AcademicYear::where('status', AppHelper::ACTIVE)->orderBy('id', 'desc')->pluck('title', 'id');
        $classes = IClass::where('status', AppHelper::ACTIVE)->orderBy('order')->pluck('name', 'id');

        $selectedYear = (int) $request->query('academic_year_id', AppHelper::getAcademicYear());
        $selectedClass = (int) $request->query('class_id', 0);
        $selectedSection = (int) $request->query('section_id', 0);

        $sections = $selectedClass
            ? Section::where('class_id', $selectedClass)->where('status', AppHelper::ACTIVE)->orderBy('name')->pluck('name', 'id')
            : collect();

        $registrations = collect();
        if ($selectedYear && $selectedClass) {
            $registrations = Registration::with(['student', 'class', 'section', 'acYear'])
                ->where('academic_year_id', $selectedYear)
                ->where('class_id', $selectedClass)
                ->when($selectedSection, function ($q) use ($selectedSection) {
                    $q->where('section_id', $selectedSection);
                })
                ->where('status', AppHelper::ACTIVE)
                ->orderBy('roll_no')
                ->get();
        }

        return view('backend.documents.id_cards', compact(
            'academicYears',
            'classes',
            'sections',
            'registrations',
            'selectedYear',
            'selectedClass',
            'selectedSection'
        ));
    }

    public function idCardsPrint(Request $request)
    {
        $yearId = (int) $request->query('academic_year_id', AppHelper::getAcademicYear());
        $classId = (int) $request->query('class_id', 0);
        $sectionId = (int) $request->query('section_id', 0);

        $selectedIds = collect((array) $request->query('registration_ids', []))
            ->map(function ($id) {
                return (int) $id;
            })
            ->filter(function ($id) {
                return $id > 0;
            })
            ->unique()
            ->values()
            ->all();

        $query = Registration::with(['student', 'class', 'section', 'acYear'])
            ->where('status', AppHelper::ACTIVE)
            ->orderBy('roll_no');

        if (!empty($selectedIds)) {
            $query->whereIn('id', $selectedIds);
        } else {
            if ($yearId > 0) {
                $query->where('academic_year_id', $yearId);
            }
            $query->where('class_id', $classId);
            if ($sectionId > 0) {
                $query->where('section_id', $sectionId);
            }
        }

        $registrations = $query->get();
        $appSettings = AppHelper::getAppSettings(null, true);
        $showBack = $request->query('side', 'both') !== 'front';

        $barcodes = $this->generateBarcodeMap($registrations, function ($reg) {
            return (string) (optional($reg->student)->student_code ?: $reg->regi_no);
        });

        return view('backend.documents.id_cards_print', compact(
            'registrations',
            'appSettings',
            'barcodes',
            'showBack'
        ));
    }

    public function employeeIdCards(Request $request)
    {
        $selectedRole = (int) $request->query('role_id', 0);
        $roles = Role::where('id', '!=', AppHelper::USER_STUDENT)
            ->where('id', '!=', AppHelper::USER_PARENTS)
            ->orderBy('name')
            ->pluck('name', 'id');

        $employees = Employee::with('role')
            ->where('status', AppHelper::ACTIVE)
            ->when($selectedRole, function ($query) use ($selectedRole) {
                $query->where('role_id', $selectedRole);
            })
            ->orderBy('name')
            ->get();

        return view('backend.documents.employee_id_cards', compact(
            'employees',
            'roles',
            'selectedRole'
        ));
    }

    public function employeeIdCardsPrint(Request $request)
    {
        $selectedRole = (int) $request->query('role_id', 0);
        $selectedIds = collect((array) $request->query('employee_ids', []))
            ->map(function ($id) {
                return (int) $id;
            })
            ->filter(function ($id) {
                return $id > 0;
            })
            ->unique()
            ->values()
            ->all();

        $query = Employee::with('role')
            ->where('status', AppHelper::ACTIVE)
            ->orderBy('name');

        if (!empty($selectedIds)) {
            $query->whereIn('id', $selectedIds);
        } elseif ($selectedRole > 0) {
            $query->where('role_id', $selectedRole);
        }

        $employees = $query->get();
        $appSettings = AppHelper::getAppSettings(null, true);
        $showBack = $request->query('side', 'both') !== 'front';

        $barcodes = $this->generateBarcodeMap($employees, function ($employee) {
            return (string) ($employee->id_card ?: 'STAFF-'.str_pad((string) $employee->id, 4, '0', STR_PAD_LEFT));
        });

        return view('backend.documents.employee_id_cards_print', compact(
            'employees',
            'appSettings',
            'barcodes',
            'showBack'
        ));
    }

    private function generateBarcodeMap($records, callable $codeResolver): array
    {
        $barcodes = [];
        if (!class_exists(\Picqer\Barcode\BarcodeGeneratorSVG::class)) {
            return $barcodes;
        }

        $generator = new \Picqer\Barcode\BarcodeGeneratorSVG();
        foreach ($records as $record) {
            $code = trim((string) $codeResolver($record));
            if ($code !== '') {
                try {
                    $barcodes[$record->id] = $generator->getBarcode($code, $generator::TYPE_CODE_128, 1.4, 28);
                } catch (\Throwable $e) {
                    $barcodes[$record->id] = '';
                }
            }
        }

        return $barcodes;
    }

    public function transcript(Request $request)
    {
        $students = Student::orderBy('name')->get(['id', 'name', 'student_code']);
        $selectedStudentId = (int) $request->query('student_id', 0);
        $student = $selectedStudentId ? Student::find($selectedStudentId) : null;

        $records = collect();
        if ($student) {
            $registrations = Registration::with(['class', 'section', 'acYear'])
                ->where('student_id', $student->id)
                ->orderBy('academic_year_id')
                ->get();

            foreach ($registrations as $registration) {
                $publishedExamIds = DB::table('result_publish')
                    ->where('academic_year_id', $registration->academic_year_id)
                    ->where('class_id', $registration->class_id)
                    ->pluck('exam_id');

                $marks = Mark::with(['subject', 'exam'])
                    ->where('registration_id', $registration->id)
                    ->whereIn('exam_id', $publishedExamIds)
                    ->orderBy('exam_id')
                    ->get();

                $results = Result::with('exam')
                    ->where('registration_id', $registration->id)
                    ->whereIn('exam_id', $publishedExamIds)
                    ->get();

                $academicRecord = AcademicRecord::where('registration_id', $registration->id)->first();

                $records->push([
                    'registration' => $registration,
                    'marks' => $marks,
                    'results' => $results,
                    'academic_record' => $academicRecord,
                ]);
            }
        }

        return view('backend.documents.transcript', compact('students', 'student', 'records'));
    }

    public function clearances()
    {
        $clearances = TransferClearance::with(['student', 'registration.class', 'academicYear', 'issuer'])
            ->orderBy('id', 'desc')
            ->paginate(25);
        $registrations = Registration::with(['student', 'class', 'acYear'])
            ->where('status', AppHelper::ACTIVE)
            ->orderBy('id', 'desc')
            ->limit(250)
            ->get();

        return view('backend.documents.clearances', compact('clearances', 'registrations'));
    }

    public function issueClearance(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'registration_id' => 'required|integer|exists:registrations,id',
            'clearance_type' => 'required|in:TRANSFER,GRADUATION,WITHDRAWAL',
            'destination_school' => 'nullable|string|max:200',
            'reason' => 'nullable|string|max:300',
            'issued_date' => 'required|date',
        ]);

        $registration = Registration::with('student')->findOrFail($data['registration_id']);

        $hasUnpaidFees = StudentFeeInvoice::where('student_id', $registration->student_id)
            ->whereIn('status', ['UNPAID', 'PARTIAL'])
            ->exists();

        $hasUnreturnedBooks = BookIssue::where('student_id', $registration->student_id)
            ->where('status', '0')
            ->exists();

        $clearance = TransferClearance::create([
            'clearance_no' => 'CLR-'.now()->format('Ymd').'-'.strtoupper(bin2hex(random_bytes(3))),
            'registration_id' => $registration->id,
            'student_id' => $registration->student_id,
            'academic_year_id' => $registration->academic_year_id,
            'clearance_type' => $data['clearance_type'],
            'fee_cleared' => !$hasUnpaidFees,
            'library_cleared' => !$hasUnreturnedBooks,
            'destination_school' => $data['destination_school'] ?? null,
            'reason' => $data['reason'] ?? null,
            'issued_date' => $data['issued_date'],
            'issued_by' => auth()->id(),
            'status' => (!$hasUnpaidFees && !$hasUnreturnedBooks) ? 'ISSUED' : 'DRAFT',
        ]);

        $auditLogger->record('documents.clearance_created', $clearance, [
            'fee_cleared' => $clearance->fee_cleared,
            'library_cleared' => $clearance->library_cleared,
        ]);

        return redirect()->route('documents.clearance_print', $clearance->id)
            ->with(
                $clearance->status === 'ISSUED' ? 'success' : 'warning',
                $clearance->status === 'ISSUED'
                    ? 'Clearance certificate issued (Fees & Library cleared).'
                    : 'Clearance saved as DRAFT because unpaid fees or unreturned library books exist.'
            );
    }

    public function printClearance($id)
    {
        $clearance = TransferClearance::with(['student', 'registration.class', 'registration.section', 'academicYear', 'issuer'])
            ->findOrFail($id);

        return view('backend.documents.clearance_print', compact('clearance'));
    }
}
