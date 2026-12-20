<?php

namespace App\Services;

use App\AcademicRecord;
use App\AcademicYear;
use App\EnrollmentApplication;
use App\Http\Helpers\AppHelper;
use App\IClass;
use App\Registration;
use App\Services\AuditLogger;
use App\Section;
use App\Student;
use App\Subject;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdmissionsService
{
    public function currentAcademicYear($lockForUpdate = false)
    {
        $academicYearId = AppHelper::getAcademicYear();
        if ($academicYearId) {
            $query = AcademicYear::where('id', $academicYearId)
                ->where('status', AppHelper::ACTIVE);
        } else {
            $query = AcademicYear::where('status', AppHelper::ACTIVE)
                ->orderBy('start_date', 'desc');
        }

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }
        $academicYear = $query->first();

        if (!$academicYear) {
            throw ValidationException::withMessages([
                'academic_year' => 'There is no active academic year. Please contact the Registrar.',
            ]);
        }

        return $academicYear;
    }

    public function submitGrade9(array $data, UploadedFile $certificate = null)
    {
        $academicYear = $this->currentAcademicYear();
        if (empty($data['ministry_exam_registration_no']) && !$certificate) {
            $this->fail('grade8_certificate', 'A Grade 8 Ministry exam number or pass certificate is required.');
        }
        $this->ensureNoDuplicateApplicant($data, $academicYear);
        if (!empty($data['ministry_exam_registration_no'])
            && EnrollmentApplication::where(
                'ministry_exam_registration_no',
                $data['ministry_exam_registration_no']
            )->exists()) {
            $this->fail('ministry_exam_registration_no', 'This Ministry exam registration number already has an application.');
        }
        $certificatePath = $certificate
            ? $certificate->store('admissions/grade8', 'local')
            : null;

        if ($certificate && !$certificatePath) {
            throw ValidationException::withMessages([
                'grade8_certificate' => 'The Grade 8 certificate could not be saved. Please try again.',
            ]);
        }

        try {
            $application = EnrollmentApplication::create([
                'academic_year_id' => $academicYear->id,
                'target_grade' => 9,
                'entry_type' => 'GRADE_9_NEW',
                'status' => 'PENDING_ADMIN_VERIFICATION',
                'name' => $data['name'],
                'dob' => $data['dob'],
                'gender' => $data['gender'],
                'nationality' => $data['nationality'],
                'email' => $data['email'] ?? null,
                'phone_no' => $data['phone_no'] ?? null,
                'permanent_address' => $data['permanent_address'],
                'ministry_exam_registration_no' => $data['ministry_exam_registration_no'] ?? null,
                'grade8_certificate_path' => $certificatePath,
            ]);
            $this->notifyNewApplication($application);

            return $application;
        } catch (\Throwable $exception) {
            if ($certificatePath) {
                Storage::disk('local')->delete($certificatePath);
            }
            throw $exception;
        }
    }

    public function submitTransfer(array $data, UploadedFile $document)
    {
        $academicYear = $this->currentAcademicYear();
        $this->validateTransferDetails($data, $academicYear);
        $this->ensureNoDuplicateApplicant($data, $academicYear);

        $documentPath = $document->store('admissions/transfers', 'local');
        if (!$documentPath) {
            throw ValidationException::withMessages([
                'transfer_document' => 'The transfer document could not be saved. Please try again.',
            ]);
        }

        try {
            $application = EnrollmentApplication::create([
                'academic_year_id' => $academicYear->id,
                'previous_academic_year_id' => $data['previous_academic_year_id'],
                'target_grade' => $data['target_grade'],
                'entry_type' => 'TRANSFER',
                'status' => 'PENDING_ADMIN_VERIFICATION',
                'name' => $data['name'],
                'dob' => $data['dob'],
                'gender' => $data['gender'],
                'nationality' => $data['nationality'],
                'email' => $data['email'] ?? null,
                'phone_no' => $data['phone_no'] ?? null,
                'permanent_address' => $data['permanent_address'],
                'previous_school' => $data['previous_school'],
                'certificate_issue_date' => $data['certificate_issue_date'],
                'transfer_document_path' => $documentPath,
            ]);
            $this->notifyNewApplication($application);

            return $application;
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($documentPath);
            throw $exception;
        }
    }

    public function submitContinuation(User $user, array $data)
    {
        $application = DB::transaction(function () use ($user, $data) {
            $student = Student::where('user_id', $user->id)->lockForUpdate()->first();
            if (!$student) {
                $this->fail('student', 'This account is not linked to a student record. Contact the Registrar.');
            }
            if ($student->lifecycle_status !== 'ACTIVE' || (string) $student->status !== AppHelper::ACTIVE) {
                $this->fail('student', 'This student record is not ACTIVE.');
            }

            $academicYear = $this->currentAcademicYear();
            $existingRegistration = Registration::where('student_id', $student->id)
                ->where('academic_year_id', $academicYear->id)
                ->first();
            $existingApplication = EnrollmentApplication::where('student_id', $student->id)
                ->where('academic_year_id', $academicYear->id)
                ->first();
            if ($existingRegistration || $existingApplication) {
                $this->fail('enrollment', 'You already have an enrollment or application for this academic year.');
            }

            $previousYearId = $academicYear->previous_year_id;
            $previousRegistration = $previousYearId
                ? Registration::where('student_id', $student->id)
                    ->where('academic_year_id', $previousYearId)
                    ->where('status', AppHelper::ACTIVE)
                    ->lockForUpdate()
                    ->first()
                : null;

            if (!$previousRegistration) {
                $latestRegistration = Registration::where('student_id', $student->id)
                    ->where('registrations.status', AppHelper::ACTIVE)
                    ->join('academic_years', 'academic_years.id', '=', 'registrations.academic_year_id')
                    ->orderBy('academic_years.start_date', 'desc')
                    ->select('registrations.*')
                    ->first();
                if ($latestRegistration && !empty($data['request_readmission'])) {
                    if (empty($data['readmission_reason'])) {
                        $this->fail('readmission_reason', 'Provide a reason for the readmission request.');
                    }

                    return EnrollmentApplication::create([
                        'student_id' => $student->id,
                        'academic_year_id' => $academicYear->id,
                        'previous_academic_year_id' => $latestRegistration->academic_year_id,
                        'previous_registration_id' => $latestRegistration->id,
                        'target_grade' => $data['target_grade'],
                        'entry_type' => 'CONTINUING',
                        'status' => 'PENDING_ADMIN_VERIFICATION',
                        'name' => $student->name,
                        'dob' => $student->dob,
                        'gender' => $student->getOriginal('gender'),
                        'nationality' => $student->nationality,
                        'email' => $student->email,
                        'phone_no' => $student->phone_no,
                        'permanent_address' => $student->permanent_address,
                        'is_readmission_case' => true,
                        'readmission_reason' => $data['readmission_reason'],
                    ]);
                }

                $this->fail('academic_year', 'The previous enrollment is expired or missing. Request Registrar review for readmission.');
            }

            $previousClass = IClass::find($previousRegistration->class_id);
            if (!$previousClass) {
                $this->fail('grade', 'The previous enrollment has no valid grade. Contact the Registrar.');
            }

            $record = AcademicRecord::where('registration_id', $previousRegistration->id)->first();
            if (!$record || !$record->published_at
                || !in_array($record->final_result, ['PROMOTED', 'PASSED'], true)
                || (int) $record->academic_year_id !== (int) $previousYearId
                || (int) $record->grade_level !== (int) $previousClass->numeric_value) {
                if (!empty($data['request_readmission']) && !empty($data['readmission_reason'])) {
                    return EnrollmentApplication::create([
                        'student_id' => $student->id,
                        'academic_year_id' => $academicYear->id,
                        'previous_academic_year_id' => $previousYearId,
                        'previous_registration_id' => $previousRegistration->id,
                        'target_grade' => $data['target_grade'],
                        'entry_type' => 'CONTINUING',
                        'status' => 'PENDING_ADMIN_VERIFICATION',
                        'name' => $student->name,
                        'dob' => $student->dob,
                        'gender' => $student->getOriginal('gender'),
                        'nationality' => $student->nationality,
                        'email' => $student->email,
                        'phone_no' => $student->phone_no,
                        'permanent_address' => $student->permanent_address,
                        'is_readmission_case' => true,
                        'readmission_reason' => $data['readmission_reason'],
                    ]);
                }
                $this->fail('final_result', 'Promotion requires a published PASSED or PROMOTED final result.');
            }

            $previousGrade = (int) $previousClass->numeric_value;
            if ($previousGrade < 9 || $previousGrade >= 12 || (int) $data['target_grade'] !== $previousGrade + 1) {
                $this->fail('target_grade', 'Students can only advance to the next grade from Grades 9 through 11.');
            }

            return EnrollmentApplication::create([
                'student_id' => $student->id,
                'academic_year_id' => $academicYear->id,
                'previous_academic_year_id' => $previousYearId,
                'previous_registration_id' => $previousRegistration->id,
                'target_grade' => $data['target_grade'],
                'entry_type' => 'CONTINUING',
                'status' => 'PENDING_REGISTRAR_PLACEMENT',
                'name' => $student->name,
                'dob' => $student->dob,
                'gender' => $student->getOriginal('gender'),
                'nationality' => $student->nationality,
                'email' => $student->email,
                'phone_no' => $student->phone_no,
                'permanent_address' => $student->permanent_address,
            ]);
        });

        $this->notifyNewApplication($application);

        return $application;
    }

    public function review($applicationId, User $reviewer, array $data)
    {
        $result = DB::transaction(function () use ($applicationId, $reviewer, $data) {
            $application = EnrollmentApplication::where('id', $applicationId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($application->status, [
                'PENDING_ADMIN_VERIFICATION',
                'PENDING_REGISTRAR_PLACEMENT',
            ], true)) {
                $this->fail('application', 'This application has already been reviewed.');
            }

            if ($data['decision'] === 'reject') {
                $application->status = 'REJECTED';
                $application->reviewed_by = $reviewer->id;
                $application->reviewed_at = Carbon::now();
                $application->review_note = $data['review_note'];
                $application->save();
                app(AuditLogger::class)->record('admissions.application_rejected', $application, [
                    'review_note_present' => !empty($data['review_note']),
                ]);

                return $application;
            }

            $academicYear = $this->currentAcademicYear(true);
            if ((int) $application->academic_year_id !== (int) $academicYear->id) {
                $this->fail('academic_year', 'This application belongs to an expired academic year.');
            }

            if ($application->entry_type === 'TRANSFER') {
                $this->validateTransferDetails([
                    'previous_academic_year_id' => $application->previous_academic_year_id,
                    'certificate_issue_date' => $application->certificate_issue_date,
                ], $academicYear);
                if (!$application->transfer_document_path) {
                    $this->fail('transfer_document', 'The transfer application has no uploaded document.');
                }
            }

            if ($application->entry_type === 'GRADE_9_NEW'
                && !$application->ministry_exam_registration_no
                && !$application->grade8_certificate_path) {
                $this->fail('grade8_certificate', 'A Grade 8 Ministry exam number or pass certificate is required.');
            }

            if ($application->entry_type === 'CONTINUING' && !$application->is_readmission_case) {
                $this->validateContinuationAtApproval($application, $academicYear);
            }
            if ($application->is_readmission_case && empty($data['review_note'])) {
                $this->fail('review_note', 'A Registrar decision note is required for readmission approval.');
            }

            $class = IClass::where('id', $data['class_id'])
                ->where('status', AppHelper::ACTIVE)
                ->lockForUpdate()
                ->first();
            if (!$class || (int) $class->numeric_value !== (int) $application->target_grade) {
                $this->fail('class_id', 'Select an active class matching the requested grade.');
            }

            $section = Section::where('id', $data['section_id'])
                ->where('class_id', $class->id)
                ->where('status', AppHelper::ACTIVE)
                ->lockForUpdate()
                ->first();
            if (!$section) {
                $this->fail('section_id', 'Select an active section belonging to the selected class.');
            }

            $sectionCount = Registration::where('academic_year_id', $academicYear->id)
                ->where('section_id', $section->id)
                ->where('status', AppHelper::ACTIVE)
                ->count();
            if ($section->capacity !== null && $sectionCount >= $section->capacity) {
                $this->fail('section_id', 'The selected section is full. Choose another section.');
            }

            $student = $application->student_id
                ? Student::where('id', $application->student_id)->lockForUpdate()->firstOrFail()
                : $this->createStudent($application, $academicYear);

            $registration = $this->createRegistration(
                $application,
                $student,
                $class,
                $section,
                $academicYear,
                $data['roll_no'] ?? null
            );

            $application->student_id = $student->id;
            $application->status = 'APPROVED';
            $application->reviewed_by = $reviewer->id;
            $application->reviewed_at = Carbon::now();
            $application->review_note = $data['review_note'] ?? null;
            $application->save();
            app(AuditLogger::class)->record('admissions.application_approved', $application, [
                'class_id' => $class->id,
                'section_id' => $section->id,
                'registration_id' => $registration->id,
            ]);

            return $application->load('student');
        });

        $this->notifyReviewDecision($result);

        return $result;
    }

    private function notifyNewApplication(EnrollmentApplication $application): void
    {
        app(RealtimeNotificationService::class)->notifyAdmins(
            'info',
            "New {$application->entry_type} admission application for Grade {$application->target_grade}: {$application->name}."
        );
    }

    private function notifyReviewDecision(EnrollmentApplication $application): void
    {
        if (!$application->student_id) {
            return;
        }

        $isApproved = $application->status === 'APPROVED';
        app(RealtimeNotificationService::class)->notifyStudentAndParents(
            (int) $application->student_id,
            $isApproved ? 'success' : 'warning',
            $isApproved
                ? "Admission Approved: {$application->name} placed in Grade {$application->target_grade}."
                : "Admission Update: application for {$application->name} was rejected."
        );
    }

    public function applicationDocument(EnrollmentApplication $application)
    {
        $path = $application->transfer_document_path ?: $application->grade8_certificate_path;
        if (!$path || !Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->download($path);
    }

    private function validateTransferDetails(array $data, AcademicYear $academicYear)
    {
        if (empty($data['target_grade']) || (int) $data['target_grade'] < 10 || (int) $data['target_grade'] > 12) {
            $this->fail('target_grade', 'Transfer applications are only accepted for Grades 10 through 12.');
        }
        if (empty($data['certificate_issue_date']) || empty($data['previous_academic_year_id'])) {
            $this->fail('transfer_document', 'The transfer issue date and previous academic year are required.');
        }
        if (!$academicYear->previous_year_id
            || (int) $data['previous_academic_year_id'] !== (int) $academicYear->previous_year_id) {
            $this->fail('previous_academic_year_id', 'The previous academic year must be the year immediately before the current active year.');
        }

        $issueDate = Carbon::parse($data['certificate_issue_date'])->startOfDay();
        $validityDays = max(1, (int) config('admissions.transfer_certificate_validity_days', 60));
        if ($issueDate->isFuture() || $issueDate->lt(Carbon::today()->subDays($validityDays))) {
            $this->fail('certificate_issue_date', 'The transfer certificate is older than the allowed validity window.');
        }
    }

    private function ensureNoDuplicateApplicant(array $data, AcademicYear $academicYear)
    {
        $query = EnrollmentApplication::where('academic_year_id', $academicYear->id)
            ->where('status', '<>', 'REJECTED')
            ->where('dob', $data['dob'])
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['name']))]);

        if (empty($data['email']) && empty($data['phone_no'])) {
            return;
        }

        $query->where(function ($contact) use ($data) {
            if (!empty($data['email'])) {
                $contact->where('email', $data['email']);
            }
            if (!empty($data['phone_no'])) {
                if (!empty($data['email'])) {
                    $contact->orWhere('phone_no', $data['phone_no']);
                } else {
                    $contact->where('phone_no', $data['phone_no']);
                }
            }
        });

        if ($query->exists()) {
            $this->fail('name', 'An application for this student already exists for the current academic year.');
        }

        $existingPersonError = AppHelper::findDuplicatePersonNameError((string) $data['name']);
        if ($existingPersonError !== null) {
            $this->fail('name', $existingPersonError);
        }
    }

    private function validateContinuationAtApproval(EnrollmentApplication $application, AcademicYear $academicYear)
    {
        $student = Student::where('id', $application->student_id)->first();
        if (!$student || $student->lifecycle_status !== 'ACTIVE' || (string) $student->status !== AppHelper::ACTIVE) {
            $this->fail('student', 'This student record is no longer ACTIVE.');
        }

        if ((int) $application->previous_academic_year_id !== (int) $academicYear->previous_year_id) {
            $this->fail('academic_year', 'The previous enrollment is expired or does not match the current academic cycle.');
        }

        $previous = Registration::where('id', $application->previous_registration_id)
            ->where('student_id', $application->student_id)
            ->where('academic_year_id', $academicYear->previous_year_id)
            ->where('status', AppHelper::ACTIVE)
            ->first();
        $record = $previous ? AcademicRecord::where('registration_id', $previous->id)->first() : null;
        $class = $previous ? IClass::find($previous->class_id) : null;
        if (!$record || !$record->published_at
            || !in_array($record->final_result, ['PROMOTED', 'PASSED'], true)
            || !$class
            || (int) $record->academic_year_id !== (int) $academicYear->previous_year_id
            || (int) $record->grade_level !== (int) $class->numeric_value
            || (int) $class->numeric_value < 9
            || (int) $class->numeric_value >= 12
            || (int) $application->target_grade !== (int) $class->numeric_value + 1) {
            $this->fail('final_result', 'Eligibility changed or the published previous-grade result is no longer valid.');
        }
    }

    private function createStudent(EnrollmentApplication $application, AcademicYear $academicYear)
    {
        $student = new Student([
            'name' => $application->name,
            'dob' => $application->dob,
            'gender' => $application->gender,
            'nationality' => $application->nationality,
            'email' => $application->email,
            'phone_no' => $application->phone_no,
            'permanent_address' => $application->permanent_address,
        ]);
        $student->status = AppHelper::ACTIVE;
        $student->save();

        return app(StudentCodeService::class)->assign($student, $academicYear);
    }

    private function createRegistration(
        EnrollmentApplication $application,
        Student $student,
        IClass $class,
        Section $section,
        AcademicYear $academicYear,
        $rollNumber
    ) {
        $registrationsCount = Registration::where('academic_year_id', $academicYear->id)
            ->where('class_id', $class->id)
            ->withTrashed()
            ->lockForUpdate()
            ->count();
        $registrationNumber = $academicYear->start_date->format('y')
            . $class->numeric_value
            . str_pad($registrationsCount + 1, 3, '0', STR_PAD_LEFT);

        if (!$rollNumber) {
            $rollNumber = (int) Registration::where('academic_year_id', $academicYear->id)
                ->where('class_id', $class->id)
                ->where('status', AppHelper::ACTIVE)
                ->max('roll_no') + 1;
        }

        $rollExists = Registration::where('academic_year_id', $academicYear->id)
            ->where('class_id', $class->id)
            ->where('status', AppHelper::ACTIVE)
            ->where('roll_no', $rollNumber)
            ->exists();
        if ($rollExists) {
            $this->fail('roll_no', 'This roll number is already assigned in the selected class and academic year.');
        }

        $registration = Registration::create([
            'regi_no' => $registrationNumber,
            'student_id' => $student->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'academic_year_id' => $academicYear->id,
            'roll_no' => $rollNumber,
            'board_regi_no' => $application->ministry_exam_registration_no,
            'old_registration_id' => $application->entry_type === 'CONTINUING'
                ? $application->previous_registration_id
                : null,
        ]);
        $registration->entry_type = $application->entry_type;
        $registration->save();

        $subjects = Subject::where('class_id', $class->id)
            ->where('type', 1)
            ->where('status', AppHelper::ACTIVE)
            ->orderBy('order')
            ->get()
            ->mapWithKeys(function ($subject) {
                return [$subject->id => ['subject_type' => '1']];
            })->toArray();
        if ($subjects) {
            $registration->subjects()->sync($subjects);
        }

        return $registration;
    }

    private function fail($field, $message)
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
