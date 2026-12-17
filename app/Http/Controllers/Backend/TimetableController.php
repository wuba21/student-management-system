<?php

namespace App\Http\Controllers\Backend;

use App\AcademicYear;
use App\ClassTimetable;
use App\Employee;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\IClass;
use App\Registration;
use App\Section;
use App\Services\AuditLogger;
use App\Subject;
use Illuminate\Http\Request;

class TimetableController extends Controller
{
    public function index(Request $request)
    {
        $academicYears = AcademicYear::where('status', AppHelper::ACTIVE)->orderBy('id', 'desc')->pluck('title', 'id');
        $classes = IClass::where('status', AppHelper::ACTIVE)->orderBy('order')->pluck('name', 'id');
        $teachers = Employee::where('role_id', AppHelper::EMP_TEACHER)
            ->where('status', AppHelper::ACTIVE)
            ->orderBy('name')
            ->pluck('name', 'id');

        $selectedYear = (int) $request->query('academic_year_id', AppHelper::getAcademicYear());
        $selectedClass = (int) $request->query('class_id', 0);
        $selectedSection = (int) $request->query('section_id', 0);

        $sections = $selectedClass
            ? Section::where('class_id', $selectedClass)->where('status', AppHelper::ACTIVE)->orderBy('name')->pluck('name', 'id')
            : collect();
        $subjects = $selectedClass
            ? Subject::where('class_id', $selectedClass)->where('status', AppHelper::ACTIVE)->orderBy('name')->pluck('name', 'id')
            : collect();

        $entries = collect();
        if ($selectedYear && $selectedClass && $selectedSection) {
            $entries = ClassTimetable::with(['subject', 'teacher', 'classInfo', 'section'])
                ->where('academic_year_id', $selectedYear)
                ->where('class_id', $selectedClass)
                ->where('section_id', $selectedSection)
                ->orderBy('day_of_week')
                ->orderBy('period_number')
                ->get();
        }

        $days = ClassTimetable::DAYS;

        return view('backend.timetable.index', compact(
            'academicYears',
            'classes',
            'sections',
            'subjects',
            'teachers',
            'entries',
            'days',
            'selectedYear',
            'selectedClass',
            'selectedSection'
        ));
    }

    public function store(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'academic_year_id' => 'required|integer|exists:academic_years,id',
            'class_id' => 'required|integer|exists:i_classes,id',
            'section_id' => 'required|integer|exists:sections,id',
            'subject_id' => 'required|integer|exists:subjects,id',
            'teacher_id' => 'nullable|integer|exists:employees,id',
            'day_of_week' => 'required|integer|min:1|max:6',
            'period_number' => 'required|integer|min:1|max:10',
            'start_time' => 'required|string|max:10',
            'end_time' => 'required|string|max:10',
            'room' => 'nullable|string|max:50',
        ]);

        $sectionClash = ClassTimetable::where('academic_year_id', $data['academic_year_id'])
            ->where('section_id', $data['section_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('period_number', $data['period_number'])
            ->exists();

        if ($sectionClash) {
            return redirect()->back()->withInput()
                ->with('error', 'That section already has a class scheduled in this day and period.');
        }

        if (!empty($data['teacher_id'])) {
            $teacherClash = ClassTimetable::where('academic_year_id', $data['academic_year_id'])
                ->where('teacher_id', $data['teacher_id'])
                ->where('day_of_week', $data['day_of_week'])
                ->where('period_number', $data['period_number'])
                ->exists();

            if ($teacherClash) {
                return redirect()->back()->withInput()
                    ->with('error', 'Selected teacher is already assigned to another class in this period.');
            }
        }

        $entry = ClassTimetable::create([
            'academic_year_id' => $data['academic_year_id'],
            'class_id' => $data['class_id'],
            'section_id' => $data['section_id'],
            'subject_id' => $data['subject_id'],
            'teacher_id' => $data['teacher_id'] ?? null,
            'day_of_week' => $data['day_of_week'],
            'period_number' => $data['period_number'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'room' => $data['room'] ?? null,
            'status' => AppHelper::ACTIVE,
        ]);

        $auditLogger->record('timetable.entry_created', $entry);

        return redirect()->route('timetable.index', [
            'academic_year_id' => $data['academic_year_id'],
            'class_id' => $data['class_id'],
            'section_id' => $data['section_id'],
        ])->with('success', 'Timetable slot added.');
    }

    public function destroy($id, AuditLogger $auditLogger)
    {
        $entry = ClassTimetable::findOrFail($id);
        $entry->delete();
        $auditLogger->record('timetable.entry_deleted', $entry);

        return redirect()->back()->with('success', 'Timetable slot removed.');
    }

    public function myTimetable()
    {
        $user = auth()->user();
        $roleId = (int) session('user_role_id', 0);
        $days = ClassTimetable::DAYS;
        $entries = collect();
        $heading = 'My Timetable';

        if ($roleId === AppHelper::USER_STUDENT && $user->student) {
            $reg = Registration::with(['class', 'section', 'acYear'])
                ->where('student_id', $user->student->id)
                ->where('status', AppHelper::ACTIVE)
                ->orderBy('id', 'desc')
                ->first();

            if ($reg) {
                $heading = trim(optional($reg->class)->name.' - '.optional($reg->section)->name).' Weekly Timetable';
                $entries = ClassTimetable::with(['subject', 'teacher'])
                    ->where('academic_year_id', $reg->academic_year_id)
                    ->where('class_id', $reg->class_id)
                    ->where('section_id', $reg->section_id)
                    ->orderBy('day_of_week')
                    ->orderBy('period_number')
                    ->get();
            }
        } elseif ($user->employee) {
            $heading = $user->employee->name.' Teaching Schedule';
            $entries = ClassTimetable::with(['subject', 'classInfo', 'section'])
                ->where('teacher_id', $user->employee->id)
                ->orderBy('day_of_week')
                ->orderBy('period_number')
                ->get();
        }

        return view('backend.timetable.my', compact('entries', 'days', 'heading'));
    }

    public function printView(Request $request)
    {
        $yearId = (int) $request->query('academic_year_id', AppHelper::getAcademicYear());
        $classId = (int) $request->query('class_id', 0);
        $sectionId = (int) $request->query('section_id', 0);

        if ($yearId <= 0 || $classId <= 0 || $sectionId <= 0) {
            return redirect()->route('timetable.index')
                ->with('warning', 'Select an academic year, class, and section before printing a timetable.');
        }

        $classInfo = IClass::findOrFail($classId);
        $section = Section::findOrFail($sectionId);
        $academicYear = AcademicYear::findOrFail($yearId);
        $days = ClassTimetable::DAYS;

        $entries = ClassTimetable::with(['subject', 'teacher'])
            ->where('academic_year_id', $yearId)
            ->where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->orderBy('day_of_week')
            ->orderBy('period_number')
            ->get();

        return view('backend.timetable.print', compact('classInfo', 'section', 'academicYear', 'days', 'entries'));
    }
}
