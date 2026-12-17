<?php

namespace App\Http\Controllers\Backend;

use App\Announcement;
use App\Assignment;
use App\ClassTimetable;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\Registration;
use App\Result;
use App\Services\AuditLogger;
use App\Services\EthiopianPaymentGatewayService;
use App\Student;
use App\StudentAttendance;
use App\StudentFeeInvoice;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ParentPortalController extends Controller
{
    public function links()
    {
        $parentUsers = User::whereHas('role', function ($q) {
            $q->where('role_id', AppHelper::USER_PARENTS);
        })->where('status', AppHelper::ACTIVE)->orderBy('name')->get();

        $students = Student::where('status', AppHelper::ACTIVE)->orderBy('name')->get();

        $links = DB::table('parent_student')
            ->join('users', 'users.id', '=', 'parent_student.parent_user_id')
            ->join('students', 'students.id', '=', 'parent_student.student_id')
            ->select(
                'parent_student.id',
                'parent_student.relationship',
                'parent_student.is_primary',
                'users.name as parent_name',
                'users.username as parent_username',
                'students.name as student_name',
                'students.student_code'
            )
            ->orderBy('users.name')
            ->get();

        return view('backend.parents.links', compact('parentUsers', 'students', 'links'));
    }

    public function storeLink(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'parent_user_id' => 'required|integer|exists:users,id',
            'student_id' => 'required|integer|exists:students,id',
            'relationship' => 'required|in:Father,Mother,Guardian,Relative',
            'is_primary' => 'nullable|boolean',
        ]);

        $parent = User::findOrFail($data['parent_user_id']);
        $parent->parentStudents()->syncWithoutDetaching([
            $data['student_id'] => [
                'relationship' => $data['relationship'],
                'is_primary' => $request->boolean('is_primary'),
            ],
        ]);

        $auditLogger->record('parent_portal.linked', $parent, ['student_id' => $data['student_id']]);

        return redirect()->route('parents.links')->with('success', 'Parent linked to student record.');
    }

    public function destroyLink($id, AuditLogger $auditLogger)
    {
        DB::table('parent_student')->where('id', $id)->delete();
        $auditLogger->record('parent_portal.unlinked', null, ['link_id' => $id]);

        return redirect()->route('parents.links')->with('success', 'Parent-student link removed.');
    }

    public function myChildren(Request $request)
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) optional($user)->is_super_admin;
        abort_unless($isSuperAdmin || (int) session('user_role_id', 0) === AppHelper::USER_PARENTS, 403);

        $children = $user->parentStudents()->orderBy('students.name')->get();
        if ($isSuperAdmin && $children->isEmpty()) {
            $children = Student::orderBy('name')->get();
        }
        if ($children->isEmpty()) {
            return view('backend.parents.portal', [
                'children' => $children,
                'selectedChild' => null,
                'registration' => null,
                'attendanceSummary' => null,
                'results' => collect(),
                'invoices' => collect(),
                'timetable' => collect(),
                'assignments' => collect(),
                'announcements' => collect(),
            ]);
        }

        $selectedId = (int) $request->query('student_id', $children->first()->id);
        $selectedChild = $children->firstWhere('id', $selectedId) ?: $children->first();

        $registration = Registration::with(['class', 'section', 'acYear'])
            ->where('student_id', $selectedChild->id)
            ->where('status', AppHelper::ACTIVE)
            ->orderBy('id', 'desc')
            ->first();

        $attendanceSummary = null;
        $results = collect();
        $timetable = collect();
        $assignments = collect();

        if ($registration) {
            $attendanceSummary = [
                'present' => StudentAttendance::where('registration_id', $registration->id)->where('present', '1')->count(),
                'absent' => StudentAttendance::where('registration_id', $registration->id)->where('present', '0')->count(),
            ];

            $publishedExams = DB::table('result_publish')
                ->where('academic_year_id', $registration->academic_year_id)
                ->where('class_id', $registration->class_id)
                ->pluck('exam_id');

            $results = Result::with('exam')
                ->where('registration_id', $registration->id)
                ->whereIn('exam_id', $publishedExams)
                ->get();

            $timetable = ClassTimetable::with(['subject', 'teacher'])
                ->where('academic_year_id', $registration->academic_year_id)
                ->where('class_id', $registration->class_id)
                ->where('section_id', $registration->section_id)
                ->orderBy('day_of_week')
                ->orderBy('period_number')
                ->get();

            $assignments = Assignment::with('subject')
                ->where('academic_year_id', $registration->academic_year_id)
                ->where('class_id', $registration->class_id)
                ->where(function ($q) use ($registration) {
                    $q->whereNull('section_id')->orWhere('section_id', $registration->section_id);
                })
                ->where('status', AppHelper::ACTIVE)
                ->orderBy('due_date', 'desc')
                ->limit(10)
                ->get();
        }

        $invoices = StudentFeeInvoice::where('student_id', $selectedChild->id)
            ->orderBy('id', 'desc')
            ->get();

        $announcements = Announcement::where('status', AppHelper::ACTIVE)
            ->whereIn('audience', ['ALL', 'PARENTS'])
            ->orderBy('published_at', 'desc')
            ->limit(10)
            ->get();

        $configuredGateways = app(EthiopianPaymentGatewayService::class)->configuredGateways();

        return view('backend.parents.portal', compact(
            'children',
            'selectedChild',
            'registration',
            'attendanceSummary',
            'results',
            'invoices',
            'timetable',
            'assignments',
            'announcements',
            'configuredGateways'
        ));
    }
}
