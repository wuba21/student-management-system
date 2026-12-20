<?php

namespace App\Http\Controllers\Backend;

use App\AcademicYear;
use App\AcademicRecord;
use App\Exam;
use App\ExamRule;
use App\Grade;
use App\Mark;
use App\Registration;
use App\Result;
use App\Section;
use App\Subject;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use App\Http\Helpers\AppHelper;
use App\IClass;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class MarkController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {

        $marks = null;
        $acYear = null;
        $class_id = null;
        $section_id = null;
        $subject_id = null;
        $exam_id = null;
        $sections = [];
        $academic_years = [];
        $subjects = [];
        $examRule = null;
        $exams = [];
        $editMode = 1;

        if ($request->isMethod('post')) {

            //inputs
            if(AppHelper::getInstituteCategory() == 'college') {
                $acYear = $request->get('academic_year_id', 0);
            }
            else{
                $acYear = AppHelper::getAcademicYear();
            }
            $class_id = $request->get('class_id',0);
            $section_id = $request->get('section_id',0);
            $subject_id = $request->get('subject_id',0);
            $exam_id = $request->get('exam_id',0);
            $teacherId = 0;
            if(session('user_role_id',0) == AppHelper::USER_TEACHER){
                $teacherId = auth()->user()->teacher->id;
            }

            //validate
            $examRule = ExamRule::where('exam_id',$exam_id)
                ->where('subject_id', $subject_id)
                ->first();
            if(!$examRule) {
                return redirect()->back()->with('error', 'Exam rules not found for this subject and exam!');
            }

            //check is result is published?
            $isPublish = DB::table('result_publish')
                ->where('academic_year_id', $acYear)
                ->where('class_id', $class_id)
                ->where('exam_id', $exam_id)
                ->count();

            if($isPublish){
                $editMode = 0;
            }

            $marks = Mark::with(['student' => function($query){
                $query->with(['info' => function($query){
                    $query->select('name','id');
                }])->select('regi_no','student_id','roll_no','id');
            }])->where('academic_year_id', $acYear)
                ->where('class_id', $class_id)
                ->where('section_id', $section_id)
                ->where('subject_id', $subject_id)
                ->where('exam_id', $exam_id)
                ->select( 'registration_id', 'section_id', 'marks', 'total_marks', 'grade', 'point', 'present','id')
                ->get()
                ->sortBy('student.roll_no');


            //detect which form submitted
             if($request->has('for_what')){

                 if($isPublish){
                     return redirect()->route('marks.index')->with('error', 'Can\'t edit marks, because result is published for this exam!');
                 }

                 if($request->get('for_what', '') == "bulk_edit"){
                     //now notify the admins about this record
                     $msg = "Class {$examRule->class->name},  {$examRule->subject->name} subject marks updated for {$examRule->exam->name} exam  by ".auth()->user()->name;
                     $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
                     // Notification end
                     return view('backend.exam.marks.bulk_edit', compact('marks', 'examRule'));
                 }
                 else if($request->get('for_what', '') == "update_all"){

                     $grade = Grade::where('id', $examRule->grade_id)->first();
                     if(!$grade){
                         return redirect()->route('marks.index')->with('error', 'Grading information not found!');
                     }

                     $gradingRules = json_decode($grade->rules);

                     [$isUpdated, $message] = $this->updateAllMarks($marks, $examRule, $gradingRules);

                     if($isUpdated){
                         //now notify the admins about this record
                         $msg = "Class {$examRule->class->name},  {$examRule->subject->name} subject marks updated for {$examRule->exam->name} exam  by ".auth()->user()->name;
                         $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
                         // Notification end
                         return back()->with('success', 'Subject marks updated successfully!');
                     }

                     return redirect()->route('marks.index')->with('error', $message);
                 }
             }


            $sections = Section::where('status', AppHelper::ACTIVE)
                ->where('class_id', $class_id)
                ->pluck('name', 'id');

            $subjectsQuery = Subject::where('status', AppHelper::ACTIVE)
                ->where('class_id', $class_id);
            if($teacherId){
                $subjectsQuery->join('teacher_subjects','teacher_subjects.subject_id','subjects.id')
                    ->where('teacher_subjects.teacher_id', $teacherId);
            }
            $subjects = $subjectsQuery->pluck('name', 'id');

            $exams = Exam::where('status', AppHelper::ACTIVE)
                ->where('class_id', $class_id)
                ->pluck('name', 'id');

        }


        $classes = IClass::where('status', AppHelper::ACTIVE)
            ->orderBy('order','asc')
            ->pluck('name', 'id');

        //if its college then have to get those academic years
        if(AppHelper::getInstituteCategory() == 'college') {
            $academic_years = AcademicYear::where('status', '1')->orderBy('id', 'desc')->pluck('title', 'id');
        }




        return view('backend.exam.marks.list', compact('marks',
            'acYear',
            'class_id',
            'section_id',
            'subject_id',
            'exam_id',
            'classes',
            'sections',
            'subjects',
            'academic_years',
            'exams',
            'examRule',
            'editMode'
        ));

    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        $students = collect();
        $acYear = null;
        $class_id = null;
        $section_id = null;
        $subject_id = null;
        $exam_id = null;
        $sections = [];
        $academic_years = [];
        $subjects = [];
        $examRule = null;
        $exams = [];

        if ($request->isMethod('post')) {
            if(AppHelper::getInstituteCategory() == 'college') {
                $acYear = $request->get('academic_year_id', 0);
            }
            else{
                $acYear = AppHelper::getAcademicYear();
            }
            $class_id = $request->get('class_id',0);
            $section_id = $request->get('section_id',0);
            $subject_id = $request->get('subject_id',0);
            $exam_id = $request->get('exam_id',0);



            // some validation before full the student
            $examInfo = Exam::where('status', AppHelper::ACTIVE)
                ->where('id', $exam_id)
                ->first();
            if(!$examInfo) {
                return redirect()->back()->with('error', 'Exam Not Found');
            }

            //check is result is published?
            $isPublish = DB::table('result_publish')
                ->where('academic_year_id', $acYear)
                ->where('class_id', $class_id)
                ->where('exam_id', $examInfo->id)
                ->count();

            if($isPublish){
                return redirect()->back()->with('error', 'Marks entry not possible! Because result is published for this exam!');
            }

            $examRule = ExamRule::where('exam_id',$exam_id)
                ->where('subject_id', $subject_id)
                ->first();
            if(!$examRule) {
                return redirect()->back()->with('error', 'Exam rules not found for this subject and exam!');
            }
            $teacherId = 0;
            if(session('user_role_id',0) == AppHelper::USER_TEACHER){
                $teacherId = auth()->user()->teacher->id;
                $subjectIds = DB::table('teacher_subjects')
                    ->where('teacher_id', $teacherId)->pluck('subject_id')->toArray();
                if(!in_array($subject_id, $subjectIds)){
                    abort(401);
                }
            }

            //validation end

            $students = Registration::with(['info' => function($query){
                    $query->select('name','id');
                }])
               ->whereHas('subjects', function($q) use($subject_id){
                   $q->where('subject_id', $subject_id);
                })
               ->whereDoesntHave('marks', function ($q) use($subject_id, $acYear, $class_id, $exam_id){
                   $q->where('subject_id', $subject_id)
                       ->where('exam_id', $exam_id)
                       ->where('class_id', $class_id)
                       ->where('academic_year_id', $acYear);
               })
//                ->with('subjects')
                ->where('academic_year_id', $acYear)
                ->where('class_id', $class_id)
                ->where('section_id', $section_id)
                ->where('status', AppHelper::ACTIVE)
                ->select( 'regi_no', 'roll_no', 'id','student_id')
                ->orderBy('roll_no','asc')
                ->take((int) config('app.per_page_marks_entry', 25))
                ->get();

            if(!$students->count()) {
                return redirect()->back()->with('warning', 'There\'s no student left for entry marks!');
            }

            $sections = Section::where('status', AppHelper::ACTIVE)
                ->where('class_id', $class_id)
                ->pluck('name', 'id');

            $subjects = Subject::where('status', AppHelper::ACTIVE)
                ->where('class_id', $class_id)
                ->when($teacherId, function ($query) use($teacherId){
                    $query->where('teacher_id', $teacherId);
                })
                ->pluck('name', 'id');

            $exams = Exam::where('status', AppHelper::ACTIVE)
                ->where('class_id', $class_id)
                ->pluck('name', 'id');

        }


        $classes = IClass::where('status', AppHelper::ACTIVE)
            ->orderBy('order','asc')
            ->pluck('name', 'id');

        //if its college then have to get those academic years
        if(AppHelper::getInstituteCategory() == 'college') {
            $academic_years = AcademicYear::where('status', '1')->orderBy('id', 'desc')->pluck('title', 'id');
        }


        return view('backend.exam.marks.add', compact('students',
            'acYear',
            'class_id',
            'section_id',
            'subject_id',
            'exam_id',
            'classes',
            'sections',
            'subjects',
            'academic_years',
            'exams',
            'examRule'
        ));
    }


    /**
     *  Old store logic in 2.0
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validateRules = [
            'academic_year_id' => 'nullable|integer',
            'class_id' => 'required|integer',
            'section_id' => 'required|integer',
            'subject_id' => 'required|integer',
            'exam_id' => 'required|integer',
            'registrationIds' => 'required|array',
            'marks_type' => 'required|array',
            'absent' => 'nullable|array',
        ];

        $this->validate($request, $validateRules);

        if(AppHelper::getInstituteCategory() == 'college') {
            $acYear = $request->get('academic_year_id');
        }
        else{
            $acYear = AppHelper::getAcademicYear();
        }

        $class_id = $request->get('class_id',0);
        $section_id = $request->get('section_id',0);
        $subject_id = $request->get('subject_id',0);
        $exam_id = $request->get('exam_id',0);

        // some validation before entry the mark
        $examInfo = Exam::where('status', AppHelper::ACTIVE)
            ->where('id', $exam_id)
            ->first();
        if(!$examInfo) {
            return redirect()->route('marks.create')->with('error', 'Exam Not Found');
        }

        $examRule = ExamRule::where('exam_id',$exam_id)
            ->where('subject_id', $subject_id)
            ->first();
        if(!$examRule) {
            return redirect()->route('marks.create')->with('error', 'Exam rules not found for this subject and exam!');
        }

        $entryExists = Mark::where('academic_year_id', $acYear)
            ->where('class_id', $class_id)
            ->where('section_id', $section_id)
            ->where('subject_id', $subject_id)
            ->where('exam_id', $exam_id)
            ->whereIn('registration_id', $request->get('registrationIds'))
            ->count();

        if($entryExists){
            return redirect()->route('marks.create')->with('error','This subject marks already exists for this exam & students!');
        }
        //validation end

        //pull grading information
        $grade = Grade::where('id', $examRule->grade_id)->first();
        if(!$grade){
            return redirect()->route('marks.create')->with('error','Grading information not found!');
        }
        $gradingRules = json_decode($grade->rules);

        //exam distributed marks rules
        $distributeMarksRules = [];
        foreach (json_decode($examRule->marks_distribution) as $rule){
            $distributeMarksRules[$rule->type] = [
                'total_marks' => $rule->total_marks,
                'pass_marks' => $rule->pass_marks
            ];
        }

        $distributedMarks = $request->get('marks_type');
        $absent = $request->get('absent');
        $timeStampNow = Carbon::now(config('app.timezone', 'Africa/Addis_Ababa'));
        $userId = auth()->user()->id;

        $marksData = [];
        $isInvalid = false;
        $message = '';

        foreach ($request->get('registrationIds') as $student){
            $marks = $distributedMarks[$student];
            [$isInvalid, $message, $totalMarks, $grade, $point, $typeWiseMarks] = $this->processMarksAndCalculateResult(
                $examRule,
                $gradingRules,
                $distributeMarksRules,
                $marks);

            if($isInvalid){
                break;
            }
            if(isset($absent[$student])){
                $grade = 'F';
                $point = 0.00;
            }

            $data = [
                'academic_year_id' => $acYear,
                'class_id' => $class_id,
                'section_id' => $section_id,
                'registration_id' => $student,
                'exam_id' => $exam_id,
                'subject_id' => $subject_id,
                'marks' => json_encode($typeWiseMarks),
                'total_marks' => $totalMarks,
                'grade' => $grade,
                'point' => $point,
                'present' => isset($absent[$student]) ? '0' : '1',
                "created_at" => $timeStampNow,
                "created_by" => $userId,
            ];

            $marksData[] = $data;
        }


        if($isInvalid){
            return redirect()->route('marks.create')->with('error', $message);
        }


        DB::beginTransaction();
        try {

            Mark::insert($marksData);
            DB::commit();
        }
        catch(\Exception $e){
            DB::rollback();
            $message = str_replace(array("\r", "\n","'","`"), ' ', $e->getMessage());
            return redirect()->route('marks.create')->with("error",$message);
        }

        $sectionInfo = Section::where('id', $section_id)->first();
        $subjectInfo = Subject::with(['class' => function($query){
            $query->select('name','id');
        }])->where('id', $subject_id)->first();
        //now notify the admins about this record
        $msg = "Class {$subjectInfo->class->name}, section {$sectionInfo->name}, {$subjectInfo->name} subject marks added for {$examInfo->name} exam  by ".auth()->user()->name;
        $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
        // Notification end

        return redirect()->route('marks.create')->with("success","Exam marks added successfully!");


    }


    /**
     * Process student entry marks and
     * calculate grade point
     *
     * @param $examRule collection
     * @param $gradingRules array
     * @param $distributeMarksRules array
     * @param $strudnetMarks array
     */
    private function processMarksAndCalculateResult($examRule, $gradingRules, $distributeMarksRules, $studentMarks) {
        $totalMarks = 0;
        $isFail = false;
        $isInvalid = false;
        $message = "";
        $typeWiseMarks = [];

        foreach ($distributeMarksRules as $type => $marksRule){
            if(!isset($studentMarks[$type])){
                $typeWiseMarks[$type] = 0;
                continue;
            }

            $marks = floatval($studentMarks[$type]);
            if($marks < 0){
                $isInvalid = true;
                $message = AppHelper::MARKS_DISTRIBUTION_TYPES[$type]. " marks cannot be negative!";
                break;
            }
            $typeWiseMarks[$type] = $marks;
            $totalMarks += $marks;

            if($marks > $marksRule['total_marks']){
                $isInvalid = true;
                $message = AppHelper::MARKS_DISTRIBUTION_TYPES[$type]. " marks is too high from exam rules marks distribution!";
                break;
            }

            // AppHelper::PASSING_RULES
            if(in_array($examRule->passing_rule, [2,3])){
                if($marks < $marksRule['pass_marks']){
                    $isFail = true;
                }
            }
        }

        //fraction number make ceiling
        $totalMarks = ceil($totalMarks);

        // AppHelper::PASSING_RULES
        if(in_array($examRule->passing_rule, [1,3])){
            if($totalMarks < $examRule->over_all_pass){
                $isFail = true;
            }
        }

        if($isFail){
            $grade = 'F';
            $point = 0.00;

            return [$isInvalid, $message, $totalMarks, $grade, $point, $typeWiseMarks];
        }

        [$grade, $point] = $this->findGradePointFromMarks($gradingRules, $totalMarks);

        return [$isInvalid, $message, $totalMarks, $grade, $point, $typeWiseMarks];

    }

    private function findGradePointFromMarks($gradingRules, $marks) {
        $grade = 'F';
        $point = 0.00;
        foreach ($gradingRules as $rule){
            if ($marks >= $rule->marks_from && $marks <= $rule->marks_upto){
                $grade = AppHelper::GRADE_TYPES[$rule->grade];
                $point = $rule->point;
                break;
            }
        }
        return [$grade, $point];
    }

    private function updateAllMarks($marks, $examRule, $gradingRules) {
        $distributeMarksRules = [];
        foreach (json_decode($examRule->marks_distribution) as $rule){
            $distributeMarksRules[$rule->type] = [
                'total_marks' => $rule->total_marks,
                'pass_marks' => $rule->pass_marks
            ];
        }

        $updates = [];
        foreach ($marks as $mark) {
            [$isInvalid, $message, $totalMarks, $grade, $point, $typeWiseMarks] =
                $this->processMarksAndCalculateResult(
                    $examRule,
                    $gradingRules,
                    $distributeMarksRules,
                    json_decode($mark->marks, true)
                );
            if($isInvalid){
                return [false, $message];
            }
            if(intval($mark->present) === 0){
                $grade = 'F';
                $point = 0.00;
            }
            $updates[] = [
                'mark' => $mark,
                'total_marks' => $totalMarks,
                'grade' => $grade,
                'point' => $point,
                'marks' => json_encode($typeWiseMarks),
            ];
        }

        DB::transaction(function () use ($updates) {
            foreach ($updates as $update) {
                $update['mark']->total_marks = $update['total_marks'];
                $update['mark']->grade = $update['grade'];
                $update['mark']->point = $update['point'];
                $update['mark']->marks = $update['marks'];
                $update['mark']->save();
            }
        });

        return [true, 'Marks recalculated.'];
    }

    private function findGradeFromPoint($point, $gradingRules) {
        $grade = 'F';

        $matchingRule = collect($gradingRules)
            ->filter(function ($rule) use ($point) {
                return $point >= floatval($rule->point);
            })
            ->sortByDesc(function ($rule) {
                return floatval($rule->point);
            })
            ->first();

        if($matchingRule){
            $grade = AppHelper::GRADE_TYPES[$matchingRule->grade];
        }

        return $grade;

    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  $id integer
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $marks = Mark::with(['student' => function($query){
                $query->with(['info' => function($query){
                    $query->select('name','id');
                }])->select('regi_no','student_id','roll_no','id');
            }])
            ->where('id',$id)
            ->select( 'id','academic_year_id','class_id','subject_id','exam_id','registration_id', 'marks', 'total_marks', 'present')
            ->first();

        if(!$marks){
            abort(404);
        }

        //these code for security purpose,
        // if some user try to edir other user data
        if(session('user_role_id',0) == AppHelper::USER_TEACHER){
            $teacherId = auth()->user()->teacher->id;
            $subjectIds = DB::table('teacher_subjects')
                ->where('teacher_id', $teacherId)->pluck('subject_id')->toArray();
            if(!in_array($marks->subject_id, $subjectIds)){
                abort(401);
            }
        }

        //check is result is published?
        $isPublish = DB::table('result_publish')
            ->where('academic_year_id', $marks->academic_year_id)
            ->where('class_id', $marks->class_id)
            ->where('exam_id', $marks->exam_id)
            ->count();

        if($isPublish){
            return redirect()->route('marks.index')->with('error', 'Can\'t edit marks, because result is published for this exam!');
        }

        $examRule = ExamRule::where('exam_id', $marks->exam_id)
            ->where('subject_id', $marks->subject_id)
            ->first();
        if(!$examRule) {
            return redirect()->route('marks.index')->with('error', 'Exam rules not found for this subject and exam!');
        }


        return view('backend.exam.marks.edit', compact('marks',
            'examRule'
        ));


    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  $id integer
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $marks = Mark::with(['subject' => function ($query) {
            $query->select('id', 'name');
        }])
        ->with(['class' => function ($query) {
            $query->select('id', 'name');
        }])
        ->with(['exam' => function ($query) {
            $query->select('id', 'name');
        }])
        ->where('id', $id)
        ->first();

        if(!$marks){
            abort(404);
        }

        //these code for security purpose,
        // if some user try to edir other user data
        if(session('user_role_id',0) == AppHelper::USER_TEACHER){
            $teacherId = auth()->user()->teacher->id;
            $subjectIds = DB::table('teacher_subjects')
                ->where('teacher_id', $teacherId)->pluck('subject_id')->toArray();
            if(!in_array($marks->subject_id, $subjectIds)){
                abort(401);
            }
        }

        //check is result is published?
        $isPublish = DB::table('result_publish')
            ->where('academic_year_id', $marks->academic_year_id)
            ->where('class_id', $marks->class_id)
            ->where('exam_id', $marks->exam_id)
            ->count();

        if($isPublish){
            return redirect()->route('marks.index')->with('error', 'Can\'t edit marks, because result is published for this exam!');
        }

        $examRule = ExamRule::where('exam_id', $marks->exam_id)
            ->where('subject_id', $marks->subject_id)
            ->first();
        if(!$examRule) {
            return redirect()->route('marks.index')->with('error', 'Exam rules not found for this subject and exam!');
        }

        $validateRules = [
            'type' => 'required|array',
            'absent' => 'nullable',
        ];

        $this->validate($request, $validateRules);

        //pull grading information
        $grade = Grade::where('id', $examRule->grade_id)->first();
        if(!$grade){
            return redirect()->route('marks.create')->with('error','Grading information not found!');
        }
        $gradingRules = json_decode($grade->rules);

        //exam distributed marks rules
        $distributeMarksRules = [];
        foreach (json_decode($examRule->marks_distribution) as $rule){
            $distributeMarksRules[$rule->type] = [
                'total_marks' => $rule->total_marks,
                'pass_marks' => $rule->pass_marks
            ];
        }


        [$isInvalid, $message, $totalMarks, $grade, $point, $typeWiseMarks] = $this->processMarksAndCalculateResult($examRule,
            $gradingRules, $distributeMarksRules, $request->get('type'));

        if($isInvalid){
            return redirect()->back()->with('error', $message);
        }
        if($request->has('absent')){
            $grade = 'F';
            $point = 0.00;
        }

        $data = [
            'marks' => json_encode($typeWiseMarks),
            'total_marks' => $totalMarks,
            'grade' => $grade,
            'point' => $point,
            'present' => $request->has('absent') ? '0' : '1',
        ];

        $marks->fill($data);
        $marks->save();

        //now notify the admins about this record
        $msg = "Class {$marks->class->name},  {$marks->subject->name} subject marks updated for {$marks->exam->name} exam  by ".auth()->user()->name;
        $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
        // Notification end

        return redirect()->route('marks.index')->with('success', 'Marks entry updated!');


    }


    /**
     * Published Result list
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function resultIndex(Request $request){


        $acYear = $request->get('academic_year_id', 0);
        $class_id = $request->get('class_id', 0);
        $section_id = $request->get('section_id', 0);
        $exam_id = $request->get('exam_id', 0);
        $students = collect();
        $sections = [];
        $exams = [];

        //in post request get the result and show it
        if ($request->isMethod('post')) {

            $validateRules = [
                'academic_year_id' => 'nullable|integer',
                'class_id' => 'required|integer',
                'exam_id' => 'required|integer',
            ];

            $this->validate($request, $validateRules);

            //check is result is published?
            $isPublish = DB::table('result_publish')
                ->where('academic_year_id', $acYear)
                ->where('class_id', $class_id)
                ->where('exam_id', $exam_id)
                ->count();

            if(!$isPublish){
                return redirect()->back()->with('error', 'Result not published for this class and exam yet!');
            }

            $students = Registration::where('status', AppHelper::ACTIVE)
                ->where('academic_year_id', $acYear)
                ->where('class_id', $class_id)
                ->when($section_id, function ($query) use($section_id){
                    $query->where('section_id', $section_id);
                })
                ->select('id','student_id','regi_no','roll_no','section_id')
                ->with(['result' => function($query) use($exam_id){
                    $query->select('registration_id','total_marks','grade', 'point')
                        ->where('exam_id', $exam_id);
                }])
                ->with(['info' => function($query){
                    $query->select('name','id');
                }])
                ->with(['section' => function($query){
                    $query->select('name','id');
                }])
                ->get();

            $sections = Section::where('status', AppHelper::ACTIVE)
                ->where('class_id', $class_id)
                ->pluck('name', 'id');

            $exams = Exam::where('status', AppHelper::ACTIVE)
                ->where('class_id', $class_id)
                ->pluck('name', 'id');

        }
        else {
            if (AppHelper::getInstituteCategory() != 'college') {
                $acYear = AppHelper::getAcademicYear();
            }
        }


        $classes = IClass::where('status', AppHelper::ACTIVE)
            ->orderBy('order','asc')
            ->pluck('name', 'id');


        $academic_years = AcademicYear::where('status', '1')->orderBy('id', 'desc')->pluck('title', 'id');


        return view('backend.exam.result.list', compact('students',
            'acYear',
            'class_id',
            'classes',
            'section_id',
            'sections',
            'academic_years',
            'exams',
            'exam_id'
        ));
    }

    /**
     * Published Result Generate
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function resultGenerate(Request $request){

        //in post request get the result and show it
        if ($request->isMethod('post')) {
            $rules = [
                'class_id' => 'required|integer',
                'exam_id' => 'required|integer',
                'publish_date' => 'required|min:10|max:11',
            ];

            //if it college then need another 2 feilds
            if(AppHelper::getInstituteCategory() == 'college') {
                $rules['academic_year_id'] = 'required|integer';
            }

            $this->validate($request, $rules);


            if (AppHelper::getInstituteCategory() == 'college') {
                $acYear = $request->get('academic_year_id', 0);
            } else {
                $acYear = AppHelper::getAcademicYear();
            }
            $class_id = $request->get('class_id', 0);
            $exam_id = $request->get('exam_id', 0);
            $publish_date = Carbon::createFromFormat('d/m/Y', $request->get('publish_date', date('d/m/Y')));

            //validation start
            //check is result is published?
            $isPublish = DB::table('result_publish')
                ->where('academic_year_id', $acYear)
                ->where('class_id', $class_id)
                ->where('exam_id', $exam_id)
                ->count();

            if($isPublish){
                return redirect()->back()->with('error', 'Result already published for this class and exam!');
            }


            //this class all section mark submitted
//            $unsubmittedSections = Section::where('status', AppHelper::ACTIVE)
//                ->where('class_id', $class_id)
//                ->whereDoesntHave('marks', function ($query) use($exam_id, $acYear, $class_id) {
//                    $query->select('section_id')
//                        ->where('academic_year_id', $acYear)
//                        ->where('class_id', $class_id)
//                        ->where('exam_id', $exam_id)
//                        ->groupBy('section_id');
//                })
//                ->count();
//
//            if($unsubmittedSections){
//                return redirect()->back()->with('error', 'All sections marks are not submitted yet!');
//            }


            //this class all subject mark submitted
//            $subjectsCount = Subject::where('status', AppHelper::ACTIVE)
//                ->where('class_id', $class_id)->count();
//
//            $submittedSubjectMarksBySection = Section::where('status', AppHelper::ACTIVE)
//                ->where('class_id', $class_id)
//                ->with(['marks' => function ($query) use($exam_id, $acYear, $class_id) {
//                    $query->select('subject_id','section_id')
//                        ->where('academic_year_id', $acYear)
//                        ->where('class_id', $class_id)
//                        ->where('exam_id', $exam_id)
//                        ->groupBy('subject_id','section_id');
//                }])
//                ->get();
//
//            $havePedningSectionMarks = false;
//            $pendingSections = [];
//            foreach ($submittedSubjectMarksBySection as $section){
//                if(count($section->marks) != $subjectsCount){
//                    $pendingSections[] = $section->name;
//                    $havePedningSectionMarks = true;
//                }
//            }
//
//            if($havePedningSectionMarks){
//                $message = "Section ".implode(',' , $pendingSections)." all subjects marks not submitted yet!";
//                return redirect()->back()->with('error', $message);
//            }
            //validation end

            //now generate the result
            // pull default grading system
            $grade_id = AppHelper::getAppSettings('result_default_grade_id');
            $grade = Grade::where('id', $grade_id)->first();
            if(!$grade){
                return redirect()->back()->with('error', 'Result grade system not set! Set it from institute settings.');
            }
            // pull exam info
            $examInfo = Exam::where('status', AppHelper::ACTIVE)
                ->where('id', $exam_id)
                ->first();
            if(!$examInfo) {
                return redirect()->back()->with('error', 'Exam Not Found');
            }

            // pull exam rules subject wise and find combine subject
            $examRules = ExamRule::where('class_id', $class_id)
                ->where('exam_id', $examInfo->id)
                ->select('subject_id','combine_subject_id','passing_rule','marks_distribution','total_exam_marks','over_all_pass')
                ->with(['subject' => function($query){
                    $query->select('id','type','exclude_in_result');
                }])
                ->get()
                ->reduce(function ($examRules, $rule){
                    $examRules[$rule->subject_id] =[
                        'combine_subject_id' => $rule->combine_subject_id,
                        'passing_rule' => $rule->passing_rule,
                        'marks_distribution' => json_decode($rule->marks_distribution),
                        'total_exam_marks' => $rule->total_exam_marks,
                        'over_all_pass' => $rule->over_all_pass,
                        'subject_type' => $rule->subject->getOriginal('type'),
                        'exclude_in_result' => $rule->subject->exclude_in_result,
                    ];
                    return $examRules;
                });


            //pull students with marks
            $students = Registration::where('status', AppHelper::ACTIVE)
                ->where('academic_year_id', $acYear)
                ->where('class_id', $class_id)
                ->select('id','student_id','roll_no','regi_no')
                ->with(['marks' => function($query) use($acYear,$class_id,$exam_id){
                    $query->select('registration_id','subject_id','marks', 'total_marks', 'point', 'present')
                        ->where('academic_year_id', $acYear)
                        ->where('class_id', $class_id)
                        ->where('exam_id', $exam_id);
                }])
                ->get();

            $markMissingStudents = [];
            $isDataMissing = false;
            $marksMissingStudentInfo = 0;
            $resultInsertData = [];
            $combineResultInsertData = [];
            $gradingRules = json_decode($grade->rules);
            $userId = auth()->user()->id;

            //loop  the students
            foreach ($students as $student){
                try {
                    $totalMarks = 0;
                    $totalPoint = 0;
                    $totalSubject = 0;
                    $combineSubjectsMarks = [];
                    $isFail = false;
                    $subjectFailCount = 0;

                    //student have in this exam or not
                    $studentSubjects = $student->subjects->reduce(function ($studentSubjects, $subject){
                        $studentSubjects[$subject->id] =  $subject->pivot->subject_type;
                        return $studentSubjects;
                    });
                    $studentMarksSubjectCount = count($student->marks);
                    if ($studentMarksSubjectCount != count($studentSubjects)) {
                        $markMissingStudents[] = $student->regi_no;
                        continue;
                    }

                    foreach ($student->marks as $marks) {
                        /**
                         * If subject need to be exclude in
                         *  Result calculation then skip it here
                         */
                        if($examRules[$marks->subject_id]['exclude_in_result']){
                            continue;
                        }


                        //find combine subjects
                        $isAndInCombineSubject = $this->isAndInCombine($marks->subject_id, $examRules);
                        if ($isAndInCombineSubject) {
                            $combineSubjectsMarks[$marks->subject_id] = $marks;

                            //skip for next subject
                            continue;
                        }

                        //find 4th subject AppHelper::SUBJECT_TYPE
                        $is4thSubject = ($studentSubjects[$marks->subject_id] == 2) ? 1 : 0;
                        if ($is4thSubject) {
                            if($marks->point >= $examInfo->elective_subject_point_addition) {
                                $totalPoint += ($marks->point - $examInfo->elective_subject_point_addition);
                            }
                            $totalMarks += $marks->total_marks;

                            //skip for next subject
                            continue;
                        }

                        //process not combine and 4th subjects
                        if (!$isAndInCombineSubject && !$is4thSubject) {

                            $totalMarks += $marks->total_marks;
                            $totalPoint += $marks->point;
                            $totalSubject++;
                            if (intval($marks->point) == 0 || intval($marks->present) == 0) {
                                $isFail = true;
                                $subjectFailCount++;
                            }

                        }
                    }


                    //now process combine subjects
                    foreach ($examRules as $subject_id => $data) {
                        if ($data['combine_subject_id'] != null) {
                            $totalSubject++;
                            $subjectMarks = $combineSubjectsMarks[$subject_id];
                            $pairSubjectMarks = $combineSubjectsMarks[$data['combine_subject_id']];

                            [$pairFail, $combineTotalMarks, $pairTotalMarks] = $this->processCombineSubjectMarks($subjectMarks, $pairSubjectMarks, $data, $examRules[$data['combine_subject_id']]);

                            $totalMarks += $combineTotalMarks;

                            if ($pairFail) {
                                //AppHelper::GRADE_TYPES
                                $pairGrade = "F";
                                $pairPoint = 0.00;
                                $isFail = true;
                                $subjectFailCount++;
                            } else {

                                [$pairGrade, $pairPoint] = $this->findGradePointFromMarks($gradingRules, $pairTotalMarks);
                                $totalPoint += $pairPoint;
                            }

                            //need to store in db for marks sheet print
                            $combineResultInsertData[] = [
                                'registration_id' => $student->id,
                                'subject_id' => $subject_id,
                                'exam_id' => $examInfo->id,
                                'total_marks' => $combineTotalMarks,
                                'grade' => $pairGrade,
                                'point' => $pairPoint,
                            ];

                        }
                    }


                    if ($totalSubject < 1) {
                        throw new \RuntimeException('No result-counting subjects are configured for this student.');
                    }
                    $finalPoint = ($totalPoint / $totalSubject);
                    if ($isFail) {
                        //AppHelper::GRADE_TYPES
                        $finalGrade = 'F';
                    } else {
                        $finalGrade = $this->findGradeFromPoint($finalPoint, $gradingRules);
                    }

                    $timeStampNow = Carbon::now(config('app.timezone', 'Africa/Addis_Ababa'));
                    $resultInsertData[] = [
                        'academic_year_id' => $acYear,
                        'class_id' => $class_id,
                        'registration_id' => $student->id,
                        'exam_id' => $examInfo->id,
                        'total_marks' => $totalMarks,
                        'grade' => $finalGrade,
                        'point' => $finalPoint,
                        'subject_fail_count' => $subjectFailCount,
                        "created_at" => $timeStampNow,
                        "created_by" => $userId,
                    ];

                }
                catch (\Exception $e){
                    $isDataMissing = true;
                    $marksMissingStudentInfo = "Regi. No. {$student->regi_no} , roll no {$student->roll_no} student subject marks can't be not processed! Need manual review.";
                    break;
                }

            }



            if($isDataMissing){
                return redirect()->back()->with("error",$marksMissingStudentInfo);
            }

            //if student not present exam time on this school
            $message = '';
            if(count($markMissingStudents)){
                $message = "Student with these ".implode(',',$markMissingStudents)." registration numbers are not attend in this exam!";
            }


            //now insert into db with transaction enabled

            DB::beginTransaction();
            try {

                Result::insert($resultInsertData);
                DB::table('result_publish')->insert([
                    'academic_year_id' => $acYear,
                    'class_id' => $class_id,
                    'exam_id' => $exam_id,
                    'publish_date' => $publish_date->format('Y-m-d')
                ]);
                DB::table('result_combines')->insert($combineResultInsertData);
                DB::commit();
            }
            catch(\Exception $e){
                DB::rollback();
                $message = str_replace(array("\r", "\n","'","`"), ' ', $e->getMessage());
                return redirect()->back()->with("error",$message);
            }

            $this->dispatchExamResultPublishedNotifications(
                (int) $acYear,
                (int) $class_id,
                $examInfo,
                $students,
                $request->boolean('send_sms')
            );

            return redirect()->back()->with("success","Result generated successfully.".$message);
        }


        $classes = IClass::where('status', AppHelper::ACTIVE)
            ->orderBy('order','asc')
            ->pluck('name', 'id');
        $academic_years = [];
        //if its college then have to get those academic years
        if(AppHelper::getInstituteCategory() == 'college') {
            $academic_years = AcademicYear::where('status', '1')->orderBy('id', 'desc')->pluck('title', 'id');
        }
        $exams = [];


        return view('backend.exam.result.generate', compact('classes', 'academic_years','exams'));
    }


    private function isAndInCombine($subject_id, $rules){
        $isCombine = false;
        foreach ($rules as $subject => $data){
            if($subject == $subject_id && $data['combine_subject_id']){
                $isCombine = true;
                break;
            }

            if($data['combine_subject_id'] == $subject_id){
                $isCombine = true;
                break;
            }
        }

        return $isCombine;
    }


    private function processCombineSubjectMarks($subjectMarks, $pairSubjectMarks, $subjectRule, $pairSubjectRule){
        $pairFail = false;

        $combineTotalMarks = ($subjectMarks->total_marks + $pairSubjectMarks->total_marks);

        if($subjectRule['total_exam_marks'] == $pairSubjectRule['total_exam_marks']){
            //dividing factor
            $totalMarks = ($combineTotalMarks/2);
        }
        else{
            //if both subject exam marks not same then it must be 2:1 ratio
            //Like: subject marks 100 pair subject marks 50
            $totalMarks = ($combineTotalMarks/ 1.5);
        }

        //fraction number make ceiling
        $totalMarks = ceil($totalMarks);

        $passingRule = $subjectRule['passing_rule'];
        // AppHelper::PASSING_RULES
        if(in_array($passingRule, [1,3])){
            if($totalMarks < $subjectRule['over_all_pass']){
                $pairFail = true;
            }
        }

        //if any subject absent then its fail
        if($subjectMarks->present == 0 || $pairSubjectMarks->present == 0){
            $pairFail = true;
        }

        // AppHelper::PASSING_RULES
        if(!$pairFail && in_array($passingRule, [2,3])){

            //acquire marks
            $combineDistributedMarks = [];
            foreach (json_decode($subjectMarks->marks) as $key => $distMarks){
                $combineDistributedMarks[$key] = floatval($distMarks);

            }

            foreach (json_decode($pairSubjectMarks->marks) as $key => $distMarks){
                $combineDistributedMarks[$key] += floatval($distMarks);

            }


            //passing rules marks
            $combineDistributeMarks = [];
            foreach ($subjectRule['marks_distribution'] as $distMarks){
                $combineDistributeMarks[$distMarks->type] = floatval($distMarks->pass_marks);
            }

            foreach ($pairSubjectRule['marks_distribution'] as $key => $distMarks){
                $combineDistributeMarks[$distMarks->type] += floatval($distMarks->pass_marks);

            }

            //now check for pass
            foreach ($combineDistributeMarks as $key => $value){
                if($combineDistributedMarks[$key] < $value){
                    $pairFail = true;
                }
            }

        }


        return [$pairFail, $combineTotalMarks, $totalMarks];

    }

    /**
     * Published Result Delete
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function resultDelete(Request $request){

        //in post request get the result and show it
        if ($request->isMethod('post')) {
            $rules = [
                'class_id' => 'required|integer',
                'exam_id' => 'required|integer',
            ];

            //if it college then need another 2 feilds
            if(AppHelper::getInstituteCategory() == 'college') {
                $rules['academic_year_id'] = 'required|integer';
            }

            $this->validate($request, $rules);


            if (AppHelper::getInstituteCategory() == 'college') {
                $acYear = $request->get('academic_year_id', 0);
            } else {
                $acYear = AppHelper::getAcademicYear();
            }
            $class_id = $request->get('class_id', 0);
            $exam_id = $request->get('exam_id', 0);

            //validation start
            //check is result is published?
            $isPublish = DB::table('result_publish')
                ->where('academic_year_id', $acYear)
                ->where('class_id', $class_id)
                ->where('exam_id', $exam_id)
                ->count();

            if(!$isPublish){
                return redirect()->back()->with('error', 'Result not published for this class and exam!');
            }


            //now delete data from db with transaction enabled
            DB::beginTransaction();
            try {

                $studentIds = Result::where('academic_year_id', $acYear)
                    ->where('class_id', $class_id)
                    ->where('exam_id', $exam_id)
                    ->pluck('registration_id');

                DB::table('results')
                    ->where('academic_year_id', $acYear)
                    ->where('class_id', $class_id)
                    ->where('exam_id', $exam_id)
                    ->delete();

                DB::table('result_publish')
                    ->where('academic_year_id', $acYear)
                    ->where('class_id', $class_id)
                    ->where('exam_id', $exam_id)
                    ->delete();

                DB::table('result_combines')
                    ->where('exam_id', $exam_id)
                    ->whereIn('registration_id', $studentIds)
                    ->delete();

                DB::commit();
            }
            catch(\Exception $e){
                DB::rollback();
                $message = str_replace(array("\r", "\n","'","`"), ' ', $e->getMessage());
                return redirect()->back()->with("error",$message);
            }

            return redirect()->back()->with("success","Result deleted successfully.");
        }


        $classes = IClass::where('status', AppHelper::ACTIVE)
            ->orderBy('order','asc')
            ->pluck('name', 'id');
        $academic_years = [];
        //if its college then have to get those academic years
        if(AppHelper::getInstituteCategory() == 'college') {
            $academic_years = AcademicYear::where('status', '1')->orderBy('id', 'desc')->pluck('title', 'id');
        }
        $exams = [];

        return view('backend.exam.result.delete', compact('classes', 'academic_years','exams'));
    }


    /**
     * Promote Student to next Academic Year form
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    private function getPromotionSections($classId, $academicYearId)
    {
        return Section::where('status', AppHelper::ACTIVE)
            ->where('class_id', $classId)
            ->orderBy('name', 'asc')
            ->get(['id', 'capacity'])
            ->map(function ($section) use ($classId, $academicYearId) {
                $registrations = Registration::where('status', AppHelper::ACTIVE)
                    ->where('academic_year_id', $academicYearId)
                    ->where('class_id', $classId)
                    ->where('section_id', $section->id)
                    ->get(['roll_no']);
                $rollNumbers = $registrations->pluck('roll_no')
                    ->filter(function ($rollNo) {
                        return $rollNo !== null;
                    })
                    ->map(function ($rollNo) {
                        return (int) $rollNo;
                    })
                    ->values()
                    ->all();
                $capacity = (int) $section->capacity;

                return [
                    'id' => (int) $section->id,
                    'capacity' => $capacity,
                    'remaining_capacity' => max(0, $capacity - $registrations->count()),
                    'roll_numbers' => $rollNumbers,
                ];
            })
            ->all();
    }

    private function nextPromotionRollNumber(array $usedRollNumbers)
    {
        $rollNumber = 1;
        while (in_array($rollNumber, $usedRollNumbers, true)) {
            $rollNumber++;
        }

        return $rollNumber;
    }

    private function allocatePromotionSection(array &$sections, &$sectionIndex)
    {
        while ($sectionIndex < count($sections)
            && $sections[$sectionIndex]['remaining_capacity'] < 1) {
            $sectionIndex++;
        }
        if ($sectionIndex >= count($sections)) {
            throw new \RuntimeException('No promotion section has available seats.');
        }

        $sectionId = $sections[$sectionIndex]['id'];
        $rollNumber = $this->nextPromotionRollNumber($sections[$sectionIndex]['roll_numbers']);
        $sections[$sectionIndex]['roll_numbers'][] = $rollNumber;
        $sections[$sectionIndex]['remaining_capacity']--;

        return [$sectionId, $rollNumber];
    }

    public function promotion(Request $request){

        $classes = IClass::where('status', AppHelper::ACTIVE)
            ->orderBy('order','asc')
            ->pluck('name', 'id');
        $academic_years = AcademicYear::where('status', '1')->orderBy('start_date','asc')->pluck('title', 'id');



        return view('backend.exam.promotion.form', compact('classes', 'academic_years'));
    }

    /**
     * Promote Student to next Academic Year
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function doPromotion(Request $request){
        $validateRules = [
            'current_academic_year_id' => 'required|integer',
            'current_class_id' => 'required|integer',
            'exam_id' => 'required|integer',
            'fail_count' => 'required|integer',
            'promote_academic_year_id' => 'required|integer',
            'promote_class_id' => 'required|integer',
        ];


        $validator = Validator::make($request->all(), $validateRules);
        if ($validator->fails()) {
            return redirect()->route('promotion.create')
                ->withErrors($validator);
        }
        //inputs
        $current_academic_year_id = $request->get('current_academic_year_id');
        $current_class_id = $request->get('current_class_id');
        $exam_id = $request->get('exam_id');
        $fail_count = $request->get('fail_count');
        $promote_academic_year_id = $request->get('promote_academic_year_id');
        $promote_class_id = $request->get('promote_class_id');

        if($current_academic_year_id == $promote_academic_year_id){
            return redirect()->back()->with('error', 'Current and promoting academic year can not be same!');
        }

        if($current_class_id == $promote_class_id){
            return redirect()->back()->with('error', 'Current and promoting class can not be same!');
        }


        $isPublish = DB::table('result_publish')
            ->where('academic_year_id', $current_academic_year_id)
            ->where('class_id', $current_class_id)
            ->where('exam_id', $exam_id)
            ->count();

        if(!$isPublish){
            return redirect()->route('promotion.create')->with('error', 'Result not published for this class and exam!');
        }


        //check have student for promotion
        $promotableStudents = Registration::where('status', AppHelper::ACTIVE)
            ->where('academic_year_id', $current_academic_year_id)
            ->where('class_id', $current_class_id)
            ->where('is_promoted', '0')
            ->count();

        if(!$promotableStudents){
            return redirect()->back()->with('error', 'There are no student left to promote from this class!');
        }

        //lower class promotion protection
        $currentClassInfo = IClass::where('id', $current_class_id)->first();
        $promoteClassInfo = IClass::where('id', $promote_class_id)->first();
        if(!$currentClassInfo || !$promoteClassInfo
            || $currentClassInfo->status != AppHelper::ACTIVE
            || $promoteClassInfo->status != AppHelper::ACTIVE) {
            return redirect()->back()->with('error', 'Current or promoting class is invalid or inactive!');
        }
        if($currentClassInfo->order > $promoteClassInfo->order){
            return redirect()->back()->with('error', 'Can not promote student from higher to lower class!');
        }
        if ((int) $currentClassInfo->numeric_value >= 9
            && (int) $currentClassInfo->numeric_value <= 11
            && (int) $promoteClassInfo->numeric_value !== (int) $currentClassInfo->numeric_value + 1) {
            return redirect()->back()->with('error', 'High school students can only be promoted to the next grade.');
        }
        if ((int) $currentClassInfo->numeric_value === 12
            && (int) $promoteClassInfo->numeric_value > 12) {
            return redirect()->back()->with('error', 'Grade 12 is the final high school grade and cannot be promoted beyond Grade 12.');
        }
        //validation end

        //pull merit students
        $meritWiseStudents =  Result::where('academic_year_id', $current_academic_year_id)
            ->where('class_id', $current_class_id)
            ->where('exam_id', $exam_id)
            ->orderBy('subject_fail_count','asc')
            ->orderBy('point','desc')
            ->orderBy('total_marks','desc')
            ->select('registration_id','subject_fail_count')
            ->with(['student' => function($q){
                $q->select('id','roll_no','student_id','shift','card_no');
            }])
            ->get();
        if(count($meritWiseStudents) !== $promotableStudents){
            return redirect()->back()->with(
                'error',
                'Promotion stopped: result records are missing for one or more students. Generate the complete result again.'
            );
        }

        $promoteClassSections = $this->getPromotionSections(
            $promote_class_id,
            $promote_academic_year_id
        );
        $currentClassSections = $this->getPromotionSections(
            $current_class_id,
            $promote_academic_year_id
        );
        if(count($promoteClassSections) === 0) {
            return redirect()->back()->with('error', 'Promoting class has no active sections!');
        }
        if(count($currentClassSections) === 0) {
            return redirect()->back()->with('error', 'Current class has no active sections!');
        }
        $nextClassPromotingStudents = [];
        $currentClassPromotingStudents = [];
        $promoteableStudentCount = 0;
        $readmitableStudentCount = 0;
        foreach ($meritWiseStudents as $record){
            if($record->subject_fail_count <= $fail_count){
                $nextClassPromotingStudents[] = $record;
                $promoteableStudentCount++;
            }
            else {
                $currentClassPromotingStudents[] = $record;
                $readmitableStudentCount++;
            }
        }

        //force validate for unwanted error
        if($promoteableStudentCount < 1 && $readmitableStudentCount < 1) {
            return redirect()->back()->with('error', 'Class'.$currentClassInfo->name.' has no student to promote or re-admit.');
        }
        $totalClassSeatCapacity = array_sum(array_column($promoteClassSections, 'remaining_capacity'));
        if($promoteableStudentCount > $totalClassSeatCapacity){
            return redirect()->back()->with('error', 'Class'.$promoteClassInfo->name.' has less capacity than promoting students! Create another section and try again.');
        }
        $totalCurrentSeatCapacity = array_sum(array_column($currentClassSections, 'remaining_capacity'));
        if($readmitableStudentCount > $totalCurrentSeatCapacity){
            return redirect()->back()->with('error', 'Class '.$currentClassInfo->name.' has less section capacity than re-admitting students!');
        }

        // pull subjects of promoting class[ core only]
        $subjects = Subject::select('id')
            ->where('class_id', $promote_class_id)
            ->where('type', 1)
            ->where('status', AppHelper::ACTIVE)
            ->orderBy('order', 'asc')
            ->get()
            ->mapWithKeys(function ($sub) {
                return [$sub->id => ['subject_type' => "1"]];
            })->toArray();

        $need_to_assign_subject = false;
        if(count($subjects)>0){
            $need_to_assign_subject = true;
        }

        //start promoting the students
        $acYearInfo = AcademicYear::where('id', $current_academic_year_id)->first();
        $newClassInfo = IClass::where('id', $promote_class_id)->first();
        $newAcYearInfo = AcademicYear::where('id', $promote_academic_year_id)->first();


        DB::beginTransaction();
        try {

            //first promote next class
            if($promoteableStudentCount > 0) {
                $sectionIndex = 0;
                foreach ($nextClassPromotingStudents as $oldStudent) {
                    $regiNo = $newAcYearInfo->start_date->format('y') . (string)$newClassInfo->numeric_value;
                    $totalStudent = Registration::where('academic_year_id', $newAcYearInfo->id)
                        ->where('class_id', $newClassInfo->id)->withTrashed()->count();
                    $regiNo .= str_pad(++$totalStudent, 3, '0', STR_PAD_LEFT);

                    [$sectionId, $rollNo] = $this->allocatePromotionSection(
                        $promoteClassSections,
                        $sectionIndex
                    );

                    $registrationData = [
                        'regi_no' => $regiNo,
                        'student_id' => $oldStudent->student->student_id,
                        'class_id' => $newClassInfo->id,
                        'section_id' => $sectionId,
                        'academic_year_id' => $newAcYearInfo->id,
                        'roll_no' => $rollNo,
                        'shift' => $oldStudent->student->shift,
                        'card_no' => $oldStudent->student->card_no,
                        'board_regi_no' => $oldStudent->student->board_regi_no,
                        'house' => $oldStudent->student->house,
                        'old_registration_id' => $oldStudent->registration_id
                    ];

                    $newStudent = Registration::create($registrationData);
                    $newStudent->entry_type = 'CONTINUING';
                    $newStudent->save();
                    # now assign subjects to him
                    if ($need_to_assign_subject) {
                        $newStudent->subjects()->sync($subjects);
                    }

                }
            }

            //re-admission start
            if($readmitableStudentCount > 0) {
                $sectionIndex = 0;
                $oldAndNewStudents = [];
                foreach ($currentClassPromotingStudents as $oldStudent) {
                    $regiNo = $newAcYearInfo->start_date->format('y') . (string)$currentClassInfo->numeric_value;
                    $totalStudent = Registration::where('academic_year_id', $newAcYearInfo->id)
                        ->where('class_id', $currentClassInfo->id)->withTrashed()->count();
                    $regiNo .= str_pad(++$totalStudent, 3, '0', STR_PAD_LEFT);

                    [$sectionId, $rollNo] = $this->allocatePromotionSection(
                        $currentClassSections,
                        $sectionIndex
                    );

                    $registrationData = [
                        'regi_no' => $regiNo,
                        'student_id' => $oldStudent->student->student_id,
                        'class_id' => $currentClassInfo->id,
                        'section_id' => $sectionId,
                        'academic_year_id' => $newAcYearInfo->id,
                        'roll_no' => $rollNo,
                        'shift' => $oldStudent->student->shift,
                        'card_no' => $oldStudent->student->card_no,
                        'board_regi_no' => $oldStudent->student->board_regi_no,
                        'house' => $oldStudent->student->house,
                        'old_registration_id' => $oldStudent->registration_id
                    ];

                    $newStudent = Registration::create($registrationData);
                    $newStudent->entry_type = 'CONTINUING';
                    $newStudent->save();
                    $oldAndNewStudents[$oldStudent->registration_id] = $newStudent;

                }

                //now add subject for old student
                $oldStudentsId = array_keys($oldAndNewStudents);
                $studentsSubjects = DB::table('student_subjects')
                    ->whereIn('registration_id', $oldStudentsId)
                    ->get()
                    ->groupBy('registration_id');

                foreach ($oldAndNewStudents as $oldId => $student) {
                    if (!isset($studentsSubjects[$oldId])) {
                        continue;
                    }

                    $subjectWithType = $studentsSubjects[$oldId]->mapWithKeys(function ($record) {
                        return [$record->subject_id => ['subject_type' => $record->subject_type]];
                    })->toArray();
                    $student->subjects()->sync($subjectWithType);
                }
            }
            // re-admission done

            if($promoteableStudentCount > 0 || $readmitableStudentCount > 0) {
                //mark all old student as promoted
                DB::table('registrations')->where('status', AppHelper::ACTIVE)
                    ->where('academic_year_id', $current_academic_year_id)
                    ->where('class_id', $current_class_id)
                    ->update(['is_promoted' => '1']);

                foreach ($meritWiseStudents as $result) {
                    $passed = (int) $result->subject_fail_count <= (int) $fail_count;
                    $grade = (int) $currentClassInfo->numeric_value;
                    AcademicRecord::updateOrCreate(
                        ['registration_id' => $result->registration_id],
                        [
                            'academic_year_id' => $current_academic_year_id,
                            'grade_level' => $grade,
                            'final_result' => $passed
                                ? ($grade >= 12 ? 'PASSED' : 'PROMOTED')
                                : 'RETAINED',
                            'exam_id' => $exam_id,
                            'published_at' => Carbon::now(),
                            'recorded_by' => auth()->id(),
                        ]
                    );
                }

                // now commit the database
                DB::commit();
            }
        }
        catch(\Exception $e){
            DB::rollback();
            $message = str_replace(array("\r", "\n","'","`"), ' ', $e->getMessage());
            return redirect()->route('promotion.create')->with("error",$message);
        }

        //invalid dashboard cache
        Cache::forget('studentCount');
        Cache::forget('student_count_by_class');
        Cache::forget('student_count_by_section');

        //now notify the admins about this record
        $msg = "{$promoteableStudentCount} students promoted to {$newClassInfo->name} class";
        if($readmitableStudentCount){
            $msg .= " and {$readmitableStudentCount} students re-admited to {$currentClassInfo->name} class";
        }
        $whom =" by ".auth()->user()->name;
        $nothing = AppHelper::sendNotificationToAdmins('info', $msg.$whom);
        // Notification end

        return redirect()->route('promotion.create')->with('success', $msg);
    }

    /**
     * Section Master Mark Roster & Class Rank Matrix.
     */
    public function masterRoster(Request $request)
    {
        $acYear = (int) $request->input('academic_year_id', 0);
        if (!$acYear && AppHelper::getInstituteCategory() !== 'college') {
            $acYear = (int) AppHelper::getAcademicYear();
        }
        $class_id = (int) $request->input('class_id', 0);
        $section_id = (int) $request->input('section_id', 0);
        $exam_id = (int) $request->input('exam_id', 0);

        $sections = $class_id
            ? Section::where('status', AppHelper::ACTIVE)->where('class_id', $class_id)->pluck('name', 'id')
            : [];
        $exams = $class_id
            ? Exam::where('status', AppHelper::ACTIVE)->where('class_id', $class_id)->pluck('name', 'id')
            : [];

        $classes = IClass::where('status', AppHelper::ACTIVE)->orderBy('order', 'asc')->pluck('name', 'id');
        $academic_years = AcademicYear::where('status', AppHelper::ACTIVE)->orderBy('id', 'desc')->pluck('title', 'id');

        $roster = null;
        if ($acYear && $class_id && $exam_id) {
            $roster = $this->buildSectionRosterData($acYear, $class_id, $section_id ?: null, $exam_id);
        }

        return view('backend.exam.result.roster', compact(
            'acYear',
            'class_id',
            'section_id',
            'exam_id',
            'classes',
            'sections',
            'academic_years',
            'exams',
            'roster'
        ));
    }

    /**
     * Printable Bulk Report Cards for an entire Grade or Section.
     */
    public function bulkReportCards(Request $request)
    {
        $data = $request->validate([
            'academic_year_id' => 'required|integer|min:1',
            'class_id' => 'required|integer|min:1',
            'section_id' => 'nullable|integer|min:0',
            'exam_id' => 'required|integer|min:1',
        ]);

        $roster = $this->buildSectionRosterData(
            (int) $data['academic_year_id'],
            (int) $data['class_id'],
            !empty($data['section_id']) ? (int) $data['section_id'] : null,
            (int) $data['exam_id']
        );

        return view('backend.exam.result.report_cards_print', [
            'roster' => $roster,
            'academicYear' => AcademicYear::find($data['academic_year_id']),
            'classInfo' => IClass::find($data['class_id']),
            'sectionInfo' => !empty($data['section_id']) ? Section::find($data['section_id']) : null,
            'examInfo' => Exam::find($data['exam_id']),
        ]);
    }

    /**
     * Build ranked section master roster data shared across roster screen and bulk report cards.
     */
    protected function buildSectionRosterData(int $acYear, int $classId, ?int $sectionId, int $examId): array
    {
        $subjects = Subject::where('class_id', $classId)
            ->where('status', AppHelper::ACTIVE)
            ->orderBy('id', 'asc')
            ->get();

        $registrations = Registration::where('status', AppHelper::ACTIVE)
            ->where('academic_year_id', $acYear)
            ->where('class_id', $classId)
            ->when($sectionId, function ($query) use ($sectionId) {
                $query->where('section_id', $sectionId);
            })
            ->with([
                'info',
                'student',
                'section',
                'marks' => function ($query) use ($acYear, $classId, $examId) {
                    $query->where('academic_year_id', $acYear)
                        ->where('class_id', $classId)
                        ->where('exam_id', $examId);
                },
                'result' => function ($query) use ($acYear, $classId, $examId) {
                    $query->where('academic_year_id', $acYear)
                        ->where('class_id', $classId)
                        ->where('exam_id', $examId);
                },
            ])
            ->orderBy('roll_no', 'asc')
            ->get();

        $rows = [];
        foreach ($registrations as $registration) {
            $marksBySubject = $registration->marks->keyBy('subject_id');
            $published = $registration->result->first();

            $computedTotal = 0.0;
            $countedSubjects = 0;
            $failedSubjects = 0;
            $subjectEntries = [];

            foreach ($subjects as $subject) {
                $mark = $marksBySubject->get($subject->id);
                $subjectMarks = $mark ? (float) $mark->total_marks : null;
                $subjectGrade = $mark ? (string) $mark->grade : null;
                $subjectPoint = $mark ? (float) $mark->point : null;
                $present = $mark ? ((string) $mark->present !== '0') : false;

                $subjectEntries[$subject->id] = [
                    'marks' => $subjectMarks,
                    'grade' => $subjectGrade,
                    'point' => $subjectPoint,
                    'present' => $present,
                    'has_mark' => $mark !== null,
                ];

                if (!(bool) $subject->exclude_in_result) {
                    if ($mark !== null) {
                        $computedTotal += $subjectMarks;
                        $countedSubjects++;
                        if (strtoupper((string) $subjectGrade) === 'F' || !$present) {
                            $failedSubjects++;
                        }
                    }
                }
            }

            $totalMarks = $published !== null ? (float) $published->total_marks : round($computedTotal, 2);
            $divisor = $countedSubjects > 0 ? $countedSubjects : max(1, $subjects->where('exclude_in_result', 0)->count());
            $average = ($countedSubjects > 0 || $published !== null) ? round($totalMarks / max(1, $divisor), 2) : 0.0;
            $finalGrade = $published ? (string) $published->grade : ($failedSubjects > 0 ? 'F' : ($countedSubjects > 0 ? 'PASS' : '-'));
            $finalPoint = $published ? (float) $published->point : ($countedSubjects > 0 ? round($registration->marks->avg('point'), 2) : 0.0);
            $isPass = $published ? (strtoupper($finalGrade) !== 'F') : ($countedSubjects > 0 && $failedSubjects === 0);

            $rows[] = [
                'registration' => $registration,
                'student_name' => optional($registration->info)->name ?: optional($registration->student)->name ?: 'Unknown Student',
                'regi_no' => $registration->regi_no,
                'roll_no' => $registration->roll_no,
                'section_name' => optional($registration->section)->name ?: '-',
                'photo' => optional($registration->info)->photo ?: optional($registration->student)->photo,
                'subjects' => $subjectEntries,
                'total_marks' => round($totalMarks, 2),
                'average' => $average,
                'grade' => $finalGrade,
                'point' => round($finalPoint, 2),
                'is_pass' => $isPass,
                'published' => $published !== null,
                'rank' => null,
                'ordinal_rank' => '-',
            ];
        }

        usort($rows, function ($a, $b) {
            if ($b['total_marks'] === $a['total_marks']) {
                return strcmp((string) $a['regi_no'], (string) $b['regi_no']);
            }
            return $b['total_marks'] <=> $a['total_marks'];
        });

        $currentRank = 0;
        $prevTotal = null;
        foreach ($rows as $index => &$row) {
            if ($prevTotal === null || abs($prevTotal - $row['total_marks']) > 0.0001) {
                $currentRank = $index + 1;
                $prevTotal = $row['total_marks'];
            }
            $row['rank'] = $currentRank;
            $row['ordinal_rank'] = $this->formatOrdinalRank($currentRank);
        }
        unset($row);

        $count = count($rows);
        $passCount = collect($rows)->where('is_pass', true)->count();

        return [
            'subjects' => $subjects,
            'rows' => $rows,
            'summary' => [
                'student_count' => $count,
                'pass_count' => $passCount,
                'fail_count' => $count - $passCount,
                'highest_total' => $count ? max(array_column($rows, 'total_marks')) : 0,
                'class_average' => $count ? round(array_sum(array_column($rows, 'average')) / $count, 2) : 0,
            ],
        ];
    }

    private function formatOrdinalRank(int $rank): string
    {
        $mod100 = $rank % 100;
        if ($mod100 >= 11 && $mod100 <= 13) {
            return $rank.'th';
        }
        switch ($rank % 10) {
            case 1:
                return $rank.'st';
            case 2:
                return $rank.'nd';
            case 3:
                return $rank.'rd';
            default:
                return $rank.'th';
        }
    }

    /**
     * Dispatch realtime & optional SMS notifications when exam results are published.
     */
    protected function dispatchExamResultPublishedNotifications(
        int $acYear,
        int $classId,
        $examInfo,
        $students,
        bool $sendSms = false
    ): void {
        try {
            if (!Schema::hasTable('notifications') || !Schema::hasTable('students')) {
                return;
            }

            $className = optional(IClass::find($classId))->name ?? 'Class';
            $academicYearTitle = optional(AcademicYear::find($acYear))->title ?? '';
            $examName = $examInfo->name ?? 'Exam';
            $fallbackMsg = "Exam results published for {$examName} ({$className} - {$academicYearTitle}). Check your portal marksheet.";

            $rendered = app(\App\Services\NotificationTemplateService::class)->render('exam_result_published', [
                'exam_name' => $examName,
                'class_name' => $className,
                'academic_year' => $academicYearTitle,
            ], $fallbackMsg) ?: $fallbackMsg;

            $realtime = app(\App\Services\RealtimeNotificationService::class);
            $smsService = app(\App\Services\SmsNotificationService::class);
            $smsReady = $sendSms && $smsService->isConfigured();

            $studentIds = collect($students)->pluck('student_id')->filter()->unique();
            if ($studentIds->isEmpty()) {
                return;
            }

            $studentRecords = \App\Student::whereIn('id', $studentIds)->get()->keyBy('id');

            foreach ($studentIds as $studentId) {
                $realtime->notifyStudentAndParents((int) $studentId, 'info', $rendered);

                if ($smsReady && $studentRecords->has($studentId)) {
                    $st = $studentRecords->get($studentId);
                    $phone = $st->guardian_phone_no ?: $st->father_phone_no ?: $st->mother_phone_no ?: $st->phone_no;
                    if ($phone) {
                        $smsService->send($phone, $rendered);
                    }
                }
            }
        } catch (\Throwable $exception) {
            Log::warning('Exam result published notification dispatch failed.', [
                'academic_year_id' => $acYear,
                'class_id' => $classId,
                'exam_id' => optional($examInfo)->id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
