<?php

namespace App\Http\Controllers\Backend;

use App\AcademicYear;
use App\EnrollmentApplication;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\Http\Helpers\CalendarHelper;
use App\Registration;
use App\Services\AdmissionsService;
use App\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PublicAdmissionsController extends Controller
{
    /**
     * @var AdmissionsService
     */
    protected $admissions;

    public function __construct(AdmissionsService $admissions)
    {
        $this->admissions = $admissions;
    }

    /**
     * Display the public online admissions portal (Grade 9 New & Transfer-In).
     */
    public function index(Request $request)
    {
        $currentAcademicYear = null;
        $admissionClosedReason = $this->closedReason();

        if ($admissionClosedReason === null && Schema::hasTable('academic_years')) {
            try {
                $currentAcademicYear = $this->admissions->currentAcademicYear();
            } catch (ValidationException $exception) {
                $admissionClosedReason = collect($exception->errors())->flatten()->first();
            }
        }

        $academicYears = Schema::hasTable('academic_years')
            ? AcademicYear::orderBy('start_date', 'desc')->get()
            : collect();

        $activeTab = $request->query('tab', old('application_tab', 'grade9'));
        if (!in_array($activeTab, ['grade9', 'transfer'], true)) {
            $activeTab = 'grade9';
        }

        return view('backend.admissions.public', compact(
            'currentAcademicYear',
            'admissionClosedReason',
            'academicYears',
            'activeTab'
        ));
    }

    /**
     * Handle Grade 9 New Admission application submission.
     */
    public function storeGrade9(Request $request)
    {
        if (!$this->isOnlineAdmissionsOpen()) {
            return redirect()->route('admissions.index', ['tab' => 'grade9'])
                ->with('error', 'Online admissions are currently closed.');
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'dob' => 'required|date',
            'gender' => 'required|in:Male,Female',
            'nationality' => 'required|string|max:100',
            'email' => 'nullable|email|max:255',
            'phone_no' => 'nullable|string|max:30',
            'permanent_address' => 'required|string|max:500',
            'ministry_exam_registration_no' => 'nullable|string|max:100',
            'grade8_certificate' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $application = $this->admissions->submitGrade9(
            $data,
            $request->file('grade8_certificate')
        );

        return redirect()->route('admissions.index', ['tab' => 'grade9'])
            ->with('success', "Grade 9 admission application #{$application->id} submitted successfully! Status: {$application->status}. The Registrar will review your submission.");
    }

    /**
     * Handle Transfer-In (Grades 9-12) application submission.
     */
    public function storeTransfer(Request $request)
    {
        if (!$this->isOnlineAdmissionsOpen()) {
            return redirect()->route('admissions.index', ['tab' => 'transfer'])
                ->with('error', 'Online admissions are currently closed.');
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'dob' => 'required|date',
            'gender' => 'required|in:Male,Female',
            'nationality' => 'required|string|max:100',
            'email' => 'nullable|email|max:255',
            'phone_no' => 'nullable|string|max:30',
            'permanent_address' => 'required|string|max:500',
            'previous_academic_year_id' => 'required|integer|exists:academic_years,id',
            'target_grade' => 'required|integer|between:9,12',
            'previous_school' => 'required|string|max:255',
            'certificate_issue_date' => 'required|date',
            'transfer_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $application = $this->admissions->submitTransfer(
            $data,
            $request->file('transfer_document')
        );

        return redirect()->route('admissions.index', ['tab' => 'transfer'])
            ->with('success', "Transfer admission application #{$application->id} submitted successfully! Status: {$application->status}. The Registrar will review your documents.");
    }

    /**
     * Display the authenticated student's continuation / readmission application form.
     */
    public function continueForm()
    {
        $user = auth()->user();
        $student = Student::where('user_id', $user->id)->first();
        $currentAcademicYear = null;
        $admissionClosedReason = $this->closedReason();

        if ($admissionClosedReason === null) {
            try {
                $currentAcademicYear = $this->admissions->currentAcademicYear();
            } catch (ValidationException $exception) {
                $admissionClosedReason = collect($exception->errors())->flatten()->first();
            }
        }

        $currentRegistration = null;
        $existingApplication = null;
        $latestRegistration = null;

        if ($student) {
            $latestRegistration = Registration::where('student_id', $student->id)
                ->with(['class', 'section', 'academicYear'])
                ->where('status', AppHelper::ACTIVE)
                ->orderBy('id', 'desc')
                ->first();

            if ($currentAcademicYear) {
                $currentRegistration = Registration::where('student_id', $student->id)
                    ->where('academic_year_id', $currentAcademicYear->id)
                    ->with(['class', 'section', 'academicYear'])
                    ->first();

                $existingApplication = EnrollmentApplication::where('student_id', $student->id)
                    ->where('academic_year_id', $currentAcademicYear->id)
                    ->orderBy('id', 'desc')
                    ->first();
            }
        }

        $defaultTargetGrade = 10;
        if ($latestRegistration && $latestRegistration->class) {
            $prevGrade = (int) $latestRegistration->class->numeric_value;
            $defaultTargetGrade = min(12, max(9, $prevGrade + 1));
        }

        return view('backend.admissions.continue', compact(
            'student',
            'currentAcademicYear',
            'admissionClosedReason',
            'currentRegistration',
            'existingApplication',
            'latestRegistration',
            'defaultTargetGrade'
        ));
    }

    /**
     * Submit a continuing or readmission application for the logged-in student.
     */
    public function storeContinuation(Request $request)
    {
        if (!$this->isOnlineAdmissionsOpen()) {
            return redirect()->route('admissions.continue')
                ->with('error', 'Online admissions are currently closed.');
        }

        $data = $request->validate([
            'target_grade' => 'required|integer|between:9,12',
            'request_readmission' => 'nullable|boolean',
            'readmission_reason' => 'nullable|string|max:2000',
        ]);

        $data['request_readmission'] = $request->boolean('request_readmission');

        $application = $this->admissions->submitContinuation(auth()->user(), $data);

        return redirect()->route('admissions.continue')
            ->with('success', "Continuation application #{$application->id} submitted successfully for Grade {$application->target_grade}! Status: {$application->status}.");
    }

    private function isOnlineAdmissionsOpen(): bool
    {
        return $this->closedReason() === null;
    }

    private function closedReason(): ?string
    {
        $startDate = AppHelper::getAppSettings('online_admissions_start_date');
        $endDate = AppHelper::getAppSettings('online_admissions_end_date');

        if (empty($startDate) || empty($endDate)) {
            return 'Online admissions are currently closed. No registration dates are scheduled.';
        }

        $timezone = config('app.timezone', 'Africa/Addis_Ababa');
        $today = Carbon::today($timezone);
        $start = Carbon::parse($startDate, $timezone)->startOfDay();
        $end = Carbon::parse($endDate, $timezone)->endOfDay();

        $startLabel = CalendarHelper::formatDual($startDate);
        $endLabel = CalendarHelper::formatDual($endDate);

        if ($today->lt($start)) {
            return "Online admissions are scheduled from {$startLabel} to {$endLabel}.";
        }

        if ($today->gt($end)) {
            return "Online admissions for {$startLabel} to {$endLabel} have ended.";
        }

        return null;
    }
}
