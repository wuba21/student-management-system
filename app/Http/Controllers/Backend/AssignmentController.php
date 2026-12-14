<?php

namespace App\Http\Controllers\Backend;

use App\AcademicYear;
use App\Assignment;
use App\AssignmentSubmission;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\IClass;
use App\Registration;
use App\Section;
use App\Services\AuditLogger;
use App\Services\RealtimeNotificationService;
use App\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $roleId = (int) session('user_role_id', 0);

        if ($roleId === AppHelper::USER_STUDENT) {
            $student = $user->student;
            $reg = $student
                ? Registration::where('student_id', $student->id)
                    ->where('status', AppHelper::ACTIVE)
                    ->orderBy('id', 'desc')
                    ->first()
                : null;
            $assignments = collect();
            if ($reg) {
                $assignments = Assignment::with(['subject', 'teacher', 'classInfo', 'section'])
                    ->where('academic_year_id', $reg->academic_year_id)
                    ->where('class_id', $reg->class_id)
                    ->where(function ($q) use ($reg) {
                        $q->whereNull('section_id')->orWhere('section_id', $reg->section_id);
                    })
                    ->where('status', AppHelper::ACTIVE)
                    ->orderBy('due_date', 'desc')
                    ->paginate(20);
            }

            return view('backend.assignments.student_index', compact('assignments', 'reg', 'student'));
        }

        $academicYears = AcademicYear::where('status', AppHelper::ACTIVE)->orderBy('id', 'desc')->pluck('title', 'id');
        $classes = IClass::where('status', AppHelper::ACTIVE)->orderBy('order')->pluck('name', 'id');
        $selectedYear = (int) $request->query('academic_year_id', AppHelper::getAcademicYear());
        $selectedClass = (int) $request->query('class_id', 0);

        $sections = $selectedClass
            ? Section::where('class_id', $selectedClass)->where('status', AppHelper::ACTIVE)->orderBy('name')->pluck('name', 'id')
            : collect();
        $subjects = $selectedClass
            ? Subject::where('class_id', $selectedClass)->where('status', AppHelper::ACTIVE)->orderBy('name')->pluck('name', 'id')
            : collect();

        $assignments = Assignment::with(['academicYear', 'classInfo', 'section', 'subject', 'teacher'])
            ->withCount('submissions')
            ->when($selectedYear, function ($q) use ($selectedYear) {
                $q->where('academic_year_id', $selectedYear);
            })
            ->when($selectedClass, function ($q) use ($selectedClass) {
                $q->where('class_id', $selectedClass);
            })
            ->orderBy('due_date', 'desc')
            ->paginate(20);

        return view('backend.assignments.index', compact(
            'assignments',
            'academicYears',
            'classes',
            'sections',
            'subjects',
            'selectedYear',
            'selectedClass'
        ));
    }

    public function store(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'academic_year_id' => 'required|integer|exists:academic_years,id',
            'class_id' => 'required|integer|exists:i_classes,id',
            'section_id' => 'nullable|integer|exists:sections,id',
            'subject_id' => 'required|integer|exists:subjects,id',
            'title' => 'required|string|max:200',
            'description' => 'required|string|max:5000',
            'due_date' => 'required|date',
            'max_marks' => 'required|numeric|min:1|max:500',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png,txt|max:5120',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('assignments', 'local');
        }

        $assignment = Assignment::create([
            'academic_year_id' => $data['academic_year_id'],
            'class_id' => $data['class_id'],
            'section_id' => $data['section_id'] ?? null,
            'subject_id' => $data['subject_id'],
            'teacher_id' => optional(auth()->user()->employee)->id,
            'created_by_user_id' => auth()->id(),
            'title' => $data['title'],
            'description' => $data['description'],
            'attachment' => $attachmentPath,
            'due_date' => $data['due_date'],
            'max_marks' => $data['max_marks'],
            'status' => AppHelper::ACTIVE,
        ]);

        $auditLogger->record('assignment.created', $assignment);
        app(RealtimeNotificationService::class)->notifyClassAudience(
            (int) $assignment->academic_year_id,
            (int) $assignment->class_id,
            $assignment->section_id ? (int) $assignment->section_id : null,
            'info',
            "New Assignment: {$assignment->title} (Due {$data['due_date']}).",
            true
        );

        return redirect()->route('assignments.index', [
            'academic_year_id' => $data['academic_year_id'],
            'class_id' => $data['class_id'],
        ])->with('success', 'Homework / assignment published.');
    }

    public function show($id)
    {
        $user = auth()->user();
        $roleId = (int) session('user_role_id', 0);
        $student = null;

        if ($roleId === AppHelper::USER_STUDENT) {
            $student = $user->student;
            abort_unless($student, 403);
        }

        $assignment = Assignment::with(['academicYear', 'classInfo', 'section', 'subject', 'teacher'])->findOrFail($id);

        if ($roleId === AppHelper::USER_STUDENT) {
            $reg = Registration::where('student_id', $student->id)
                ->where('academic_year_id', $assignment->academic_year_id)
                ->where('class_id', $assignment->class_id)
                ->where('status', AppHelper::ACTIVE)
                ->first();

            abort_unless(
                $reg && ($assignment->section_id === null || (int) $assignment->section_id === (int) $reg->section_id),
                403
            );

            $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
                ->where('registration_id', $reg->id)
                ->first();

            return view('backend.assignments.student_show', compact('assignment', 'reg', 'submission'));
        }

        $submissions = AssignmentSubmission::with(['student', 'registration'])
            ->where('assignment_id', $assignment->id)
            ->orderBy('submitted_at', 'desc')
            ->get();

        return view('backend.assignments.show', compact('assignment', 'submissions'));
    }

    public function submit(Request $request, $id, AuditLogger $auditLogger)
    {
        $user = auth()->user();
        $student = $user->student;
        abort_unless(
            (int) session('user_role_id', 0) === AppHelper::USER_STUDENT && $student,
            403
        );
        $assignment = Assignment::findOrFail($id);

        $reg = Registration::where('student_id', $student->id)
            ->where('academic_year_id', $assignment->academic_year_id)
            ->where('class_id', $assignment->class_id)
            ->where('status', AppHelper::ACTIVE)
            ->firstOrFail();

        abort_unless($assignment->section_id === null || (int) $assignment->section_id === (int) $reg->section_id, 403);

        $data = $request->validate([
            'notes' => 'required|string|max:4000',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png,txt|max:5120',
        ]);

        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('registration_id', $reg->id)
            ->first();

        $attachmentPath = $existing ? $existing->attachment : null;
        if ($request->hasFile('attachment')) {
            if ($attachmentPath && Storage::disk('local')->exists($attachmentPath)) {
                Storage::disk('local')->delete($attachmentPath);
            }
            $attachmentPath = $request->file('attachment')->store('assignment_submissions', 'local');
        }

        $submission = AssignmentSubmission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'registration_id' => $reg->id,
            ],
            [
                'student_id' => $student->id,
                'notes' => $data['notes'],
                'attachment' => $attachmentPath,
                'submitted_at' => now(),
            ]
        );

        $auditLogger->record('assignment.submitted', $submission);

        return redirect()->route('assignments.show', $assignment->id)->with('success', 'Submission uploaded.');
    }

    public function gradeSubmission(Request $request, $submissionId, AuditLogger $auditLogger)
    {
        $submission = AssignmentSubmission::with('assignment')->findOrFail($submissionId);
        $max = (float) $submission->assignment->max_marks;

        $data = $request->validate([
            'marks_obtained' => 'required|numeric|min:0|max:'.$max,
            'feedback' => 'nullable|string|max:2000',
        ]);

        $submission->marks_obtained = $data['marks_obtained'];
        $submission->feedback = $data['feedback'] ?? null;
        $submission->graded_by = auth()->id();
        $submission->graded_at = now();
        $submission->save();

        $auditLogger->record('assignment.submission_graded', $submission);
        app(RealtimeNotificationService::class)->notifyStudentAndParents(
            (int) $submission->student_id,
            'success',
            "Assignment Graded: {$submission->assignment->title} ({$submission->marks_obtained}/{$submission->assignment->max_marks})."
        );

        return redirect()->route('assignments.show', $submission->assignment_id)->with('success', 'Submission graded.');
    }

    public function download($type, $id)
    {
        $user = auth()->user();
        $roleId = (int) session('user_role_id', 0);
        $student = null;

        if ($roleId === AppHelper::USER_STUDENT) {
            $student = $user->student;
            abort_unless($student, 403);
        }

        if ($type === 'assignment') {
            $item = Assignment::findOrFail($id);
            if ($roleId === AppHelper::USER_STUDENT) {
                $reg = Registration::where('student_id', $student->id)
                    ->where('academic_year_id', $item->academic_year_id)
                    ->where('class_id', $item->class_id)
                    ->where('status', AppHelper::ACTIVE)
                    ->when($item->section_id !== null, function ($query) use ($item) {
                        $query->where('section_id', $item->section_id);
                    })
                    ->first();
                abort_unless($reg, 403);
            }
            abort_unless($item->attachment && Storage::disk('local')->exists($item->attachment), 404);

            return Storage::disk('local')->download($item->attachment);
        }

        $submission = AssignmentSubmission::findOrFail($id);
        if ($roleId === AppHelper::USER_STUDENT) {
            abort_unless($student->id === $submission->student_id, 403);
        }
        abort_unless($submission->attachment && Storage::disk('local')->exists($submission->attachment), 404);

        return Storage::disk('local')->download($submission->attachment);
    }

    public function destroy($id, AuditLogger $auditLogger)
    {
        $assignment = Assignment::findOrFail($id);
        $assignment->delete();
        $auditLogger->record('assignment.deleted', $assignment);

        return redirect()->route('assignments.index')->with('success', 'Assignment deleted.');
    }
}
