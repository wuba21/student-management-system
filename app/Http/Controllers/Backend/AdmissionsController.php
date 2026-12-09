<?php

namespace App\Http\Controllers\Backend;

use App\AcademicYear;
use App\EnrollmentApplication;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\IClass;
use App\Section;
use App\Services\AdmissionsService;
use App\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdmissionsController extends Controller
{
    protected $admissions;

    public function __construct(AdmissionsService $admissions)
    {
        $this->admissions = $admissions;
    }

    public function index()
    {
        return view('backend.admissions.index');
    }

    public function grade9Form()
    {
        try {
            $academicYear = $this->admissions->currentAcademicYear();
        } catch (ValidationException $exception) {
            return redirect()->route('admissions.index')
                ->with('warning', $exception->errors()['academic_year'][0]);
        }

        return view('backend.admissions.grade9', [
            'academicYear' => $academicYear,
        ]);
    }

    public function submitGrade9(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:255',
            'dob' => 'required|date|before:today',
            'gender' => 'required|integer|in:1,2',
            'nationality' => 'required|string|max:50',
            'email' => 'nullable|email|max:100',
            'phone_no' => 'nullable|string|max:15',
            'permanent_address' => 'required|string|max:500',
            'ministry_exam_registration_no' => 'required_without:grade8_certificate|nullable|string|max:64',
            'grade8_certificate' => 'required_without:ministry_exam_registration_no|nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ], [
            'ministry_exam_registration_no.required_without' => 'Enter the official Grade 8 Ministry exam number or upload a pass certificate.',
            'grade8_certificate.required_without' => 'Upload the Grade 8 pass certificate or enter the Ministry exam number.',
        ]);

        $application = $this->admissions->submitGrade9($data, $request->file('grade8_certificate'));

        return redirect()->route('admissions.index')
            ->with('success', 'Application ' . $application->id . ' submitted. It remains pending until the Registrar verifies the Grade 8 evidence.');
    }

    public function transferForm()
    {
        try {
            $academicYear = $this->admissions->currentAcademicYear();
        } catch (ValidationException $exception) {
            return redirect()->route('admissions.index')
                ->with('warning', $exception->errors()['academic_year'][0]);
        }

        return view('backend.admissions.transfer', [
            'academicYear' => $academicYear,
            'previousYears' => AcademicYear::orderBy('start_date', 'desc')
                ->pluck('title', 'id'),
        ]);
    }

    public function submitTransfer(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:255',
            'dob' => 'required|date|before:today',
            'gender' => 'required|integer|in:1,2',
            'nationality' => 'required|string|max:50',
            'email' => 'nullable|email|max:100',
            'phone_no' => 'nullable|string|max:15',
            'permanent_address' => 'required|string|max:500',
            'target_grade' => 'required|integer|between:10,12',
            'previous_school' => 'required|string|max:150',
            'previous_academic_year_id' => 'required|integer|exists:academic_years,id',
            'certificate_issue_date' => 'required|date|before_or_equal:today',
            'transfer_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $application = $this->admissions->submitTransfer($data, $request->file('transfer_document'));

        return redirect()->route('admissions.index')
            ->with('success', 'Application ' . $application->id . ' submitted. It remains pending until the Registrar verifies the document.');
    }

    public function continuingForm()
    {
        $student = Student::where('user_id', auth()->id())->first();
        if (!$student) {
            return redirect()->route('user.dashboard')
                ->with('warning', 'This account is not linked to a student record. Contact the Registrar.');
        }

        try {
            $academicYear = $this->admissions->currentAcademicYear();
        } catch (ValidationException $exception) {
            return redirect()->route('admissions.index')
                ->with('warning', $exception->errors()['academic_year'][0]);
        }

        return view('backend.admissions.continuing', [
            'student' => $student,
            'academicYear' => $academicYear,
        ]);
    }

    public function submitContinuing(Request $request)
    {
        $data = $request->validate([
            'target_grade' => 'required|integer|between:9,12',
            'request_readmission' => 'nullable|boolean',
            'readmission_reason' => 'required_if:request_readmission,1|nullable|string|max:1000',
        ]);

        $application = $this->admissions->submitContinuation(auth()->user(), $data);
        $message = $application->is_readmission_case
            ? 'Readmission request sent to the Registrar for review.'
            : 'Eligibility checks passed. Your re-enrollment request is awaiting class and section placement.';

        return redirect()->route('admissions.index')->with('success', $message);
    }

    public function reviewIndex()
    {
        $applications = EnrollmentApplication::with(['student', 'academicYear'])
            ->whereIn('status', ['PENDING_ADMIN_VERIFICATION', 'PENDING_REGISTRAR_PLACEMENT'])
            ->orderBy('created_at')
            ->paginate(25);
        $classes = IClass::where('status', AppHelper::ACTIVE)
            ->whereBetween('numeric_value', [9, 12])
            ->orderBy('numeric_value')
            ->get();
        $sections = Section::where('status', AppHelper::ACTIVE)
            ->with('class')
            ->orderBy('class_id')
            ->orderBy('name')
            ->get();

        return view('backend.admissions.review', compact('applications', 'classes', 'sections'));
    }

    public function reviewDecision(Request $request, $id)
    {
        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'class_id' => 'required_if:decision,approve|nullable|integer|exists:i_classes,id',
            'section_id' => 'required_if:decision,approve|nullable|integer|exists:sections,id',
            'roll_no' => 'nullable|integer|min:1',
            'review_note' => 'required_if:decision,reject|nullable|string|max:2000',
        ]);

        $this->admissions->review($id, auth()->user(), $data);

        return redirect()->route('admissions.review_index')
            ->with('success', $data['decision'] === 'approve'
                ? 'Application approved and enrollment created.'
                : 'Application rejected.');
    }

    public function document($id)
    {
        $application = EnrollmentApplication::findOrFail($id);
        return $this->admissions->applicationDocument($application);
    }
}
