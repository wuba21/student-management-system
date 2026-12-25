<?php

namespace App\Http\Controllers\Backend;

use App\Exam;
use App\ExamRule;
use App\Grade;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\IClass;
use App\Subject;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        // check for ajax request here
        if($request->ajax()){

            //exam list by class
            $class_id = $request->query->get('class_id', 0);
            $onlyOpenForExam = $request->query->get('open_for_exam', '');

            if($class_id){
                $exams = Exam::where('status', AppHelper::ACTIVE)
                    ->where('class_id', $class_id)
                    ->if(strlen($onlyOpenForExam), 'open_for_marks_entry', '=', true)
                    ->select('name as text', 'id')
                    ->orderBy('name', 'asc')
                    ->get();

                return response()->json($exams);
            }

            // single exam details
            $exam_id = $request->query->get('exam_id', 0);
            $examInfo = Exam::select('marks_distribution_types')
                ->where('id',$exam_id)
                ->where('status', AppHelper::ACTIVE)
                ->first();
            if($examInfo){
                $marksDistributionTypes = [];
                foreach (json_decode($examInfo->marks_distribution_types) as $type){
                    $marksDistributionTypes[] = [
                        'id' => $type,
                        'text' => AppHelper::MARKS_DISTRIBUTION_TYPES[$type]
                    ];
                }

                return response()->json($marksDistributionTypes);
            }
            return response('Exam not found!', 404);
        }

        $class_id = $request->query->get('class', 0);
        $isStudent = (int) session('user_role_id', 0) === AppHelper::USER_STUDENT
            && !(bool) optional(auth()->user())->is_super_admin;

        if ($isStudent && !$class_id && auth()->check()) {
            $student = auth()->user()->student;
            if ($student) {
                $reg = \App\Registration::where('student_id', $student->id)
                    ->where('status', AppHelper::ACTIVE)
                    ->orderBy('id', 'desc')
                    ->first();
                if ($reg) {
                    $class_id = $reg->class_id;
                }
            }
        }

        $examsQuery = Exam::iclass($class_id)->with('class');
        if ($isStudent) {
            $examsQuery->where('status', AppHelper::ACTIVE);
        }
        $exams = $examsQuery->get();

        $classes = IClass::where('status', AppHelper::ACTIVE)
            ->orderBy('order','asc')
            ->pluck('name', 'id');
        $iclass = $class_id;

        return view('backend.exam.list', compact('exams','classes', 'iclass'));
    }

    /**
     * Display a listing exam for public use
     *
     * @return \Illuminate\Http\Response
     */
    public function indexPublic(Request $request)
    {
        // check for ajax request here
        if($request->ajax()){

            //exam list by class
            $class_id = $request->query->get('class_id', 0);
            if($class_id){
                $exams = Exam::where('status', AppHelper::ACTIVE)
                    ->where('class_id', $class_id)
                    ->select('name as text', 'id')
                    ->orderBy('name', 'asc')->get();

                return response()->json($exams);
            }

            // single exam details
            $exam_id = $request->query->get('exam_id', 0);
            $examInfo = Exam::select('marks_distribution_types')
                ->where('id',$exam_id)
                ->where('status', AppHelper::ACTIVE)
                ->first();
            if($examInfo){
                $marksDistributionTypes = [];
                foreach (json_decode($examInfo->marks_distribution_types) as $type){
                    $marksDistributionTypes[] = [
                        'id' => $type,
                        'text' => AppHelper::MARKS_DISTRIBUTION_TYPES[$type]
                    ];
                }

                return response()->json($marksDistributionTypes);
            }
            return response('Exam not found!', 404);
        }

        return response('Bad request!', 400);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $exam = null;
        $marksDistributionTypes = [1,2];

        $classes = IClass::where('status', AppHelper::ACTIVE)
            ->orderBy('order','asc')
            ->pluck('name', 'id');

        $open_for_marks_entry = 0;

        return view('backend.exam.add', compact('exam', 'marksDistributionTypes','classes','open_for_marks_entry'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

        $this->validate(
            $request, [
                'name' => 'required|max:255',
                'class_id' => 'required|integer',
                'elective_subject_point_addition' => 'required|numeric',
                'marks_distribution_types' => 'required|array',
            ]
        );


        $data = $request->all();
        $data['marks_distribution_types'] = json_encode($data['marks_distribution_types']);
        if($request->has('open_for_marks_entry')){
            $data['open_for_marks_entry'] = true;
        }

        // now save employee
        Exam::create($data);

        //now notify the admins about this record
        $msg = $data['name']." exam added by ".auth()->user()->name;
        $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
        // Notification end

        return redirect()->route('exam.create')->with('success', 'Exam added!');

    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  $id integer
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $exam = Exam::findOrFail($id);
        //todo: need protection to massy events. like modify after used or delete after user
        $marksDistributionTypes = json_decode($exam->marks_distribution_types,true);

        $open_for_marks_entry = $exam->open_for_marks_entry;

        return view('backend.exam.add', compact('exam', 'marksDistributionTypes', 'open_for_marks_entry'));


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

        $exam = Exam::findOrFail($id);
        //todo: need protection to massy events. like modify after used or delete after user
        $this->validate(
            $request, [
                'name' => 'required|max:255',
                'elective_subject_point_addition' => 'required|numeric',
                'marks_distribution_types' => 'required|array',
            ]
        );


        $data = $request->all();
        unset($data['class_id']);
        $data['marks_distribution_types'] = json_encode($data['marks_distribution_types']);
        if($request->has('open_for_marks_entry')){
            $data['open_for_marks_entry'] = true;
        }
        else {
            $data['open_for_marks_entry'] = false;
        }


        $exam->fill($data);
        $exam->save();

        return redirect()->route('exam.index')->with('success', 'Exam Updated!');
    }


    /**
     * Destroy the resource
     */
    public function destroy($id) {
        $exam = Exam::findOrFail($id);
        $exam->delete();
        //todo: need protection to massy events. like modify after used or delete after user
        return redirect()->route('exam.index')->with('success', 'Exam Deleted!');
    }

    /**
     * status change
     * @return mixed
     */
    public function changeStatus(Request $request, $id=0)
    {

        $exam =  Exam::findOrFail($id);
        if(!$exam){
            return [
                'success' => false,
                'message' => 'Record not found!'
            ];
        }

        if($request->has('open_entry')){
            $exam->open_for_marks_entry = $request->get('status');
            $exam->save();

            return [
                'success' => true,
                'message' => 'Record updated.'
            ];
        }

        $exam->status = (string)$request->get('status');
        $exam->save();

        return [
            'success' => true,
            'message' => 'Status updated.'
        ];

    }


    /**
     * grade  manage
     * @return \Illuminate\Http\Response
     */
    public function gradeIndex(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {//
            $this->validate($request, [
                'hiddenId' => 'required|integer',
            ]);
            $grade = Grade::findOrFail($request->get('hiddenId'));
            $haveRules = ExamRule::where('grade_id', $grade->id)->count();
            if($haveRules){
                return redirect()->route('exam.grade.index')->with('error', 'Can not delete! Grade used in exam rules.');
            }

            $grade->delete();

            //now notify the admins about this record
            $msg = $grade->name." grade deleted by ".auth()->user()->name;
            $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
            // Notification end

            return redirect()->route('exam.grade.index')->with('success', 'Record deleted!');
        }

        // check for ajax request here
        if($request->ajax()){
            $grade_id = $request->query->get('grade_id', 0);
            $gradeInfo = Grade::select('rules')
                ->where('id',$grade_id)
                ->first();
            if($gradeInfo){
                $rules = json_decode($gradeInfo->rules);
                $marksUpto = [];
                foreach ($rules as $rule) {
                    $marksUpto[] = floatval($rule->marks_upto);
                }

                $totalMarks = count($marksUpto) ? max($marksUpto) : 0;
                $passingRules = array_filter($rules, function ($rule) {
                    return intval($rule->grade) !== 7;
                });
                $passingMarks = count($passingRules)
                    ? min(array_map(function ($rule) {
                        return floatval($rule->marks_from);
                    }, $passingRules))
                    : 0;

                $data = [
                    'totalMarks' => $totalMarks,
                    'passingMarks' => $passingMarks,
                ];

                return response()->json($data);
            }
            return response('Grade not found!', 404);
        }
        //for get request
        $grades = Grade::get();
        return view('backend.exam.grade.list', compact('grades'));
    }

    /**
     * grade create, read, update manage
     * @return \Illuminate\Http\Response
     */
    public function gradeCru(Request $request, $id=0)
    {
        //for save on POST request
        if ($request->isMethod('post')) {

            //protection to prevent massy event. Like edit grade after its use in rules
            // or marks entry
            if($id){
                $grade = Grade::find($id);
                //if grade use then can't edit it
                if($grade) {
                    $haveRules = ExamRule::where('grade_id', $grade->id)->count();
                    if ($haveRules) {
                        return redirect()->route('exam.grade.index')->with('error', 'Can not Edit! Grade used in exam rules.');
                    }
                }
            }

            $this->validate($request, [
                'name' => 'required|max:255',
                'grade' => 'required|array',
                'point' => 'required|array',
                'marks_from' => 'required|array',
                'marks_upto' => 'required|array',
            ]);

            $rules = [];
            $inputs = $request->all();
            if(count($inputs['grade']) !== count($inputs['point'])
                || count($inputs['grade']) !== count($inputs['marks_from'])
                || count($inputs['grade']) !== count($inputs['marks_upto'])){
                return redirect()->back()->with('error', 'Grading rules are incomplete.');
            }
            foreach ($inputs['grade'] as $key => $value){
                if(floatval($inputs['marks_from'][$key]) > floatval($inputs['marks_upto'][$key])){
                    return redirect()->back()->with('error', 'A grade marks-from value cannot exceed its marks-up-to value.');
                }
                $rules[] = [
                    'grade' => $value,
                    'point' => $inputs['point'][$key],
                    'marks_from' => $inputs['marks_from'][$key],
                    'marks_upto' => $inputs['marks_upto'][$key]
                ];
            }

            $data = [
                'name' => $request->get('name'),
                'rules' => json_encode($rules)
            ];

            Grade::updateOrCreate(
                ['id' => $id],
                $data
            );

            if(!$id){
                //now notify the admins about this record
                $msg = $data['name']." graded added by ".auth()->user()->name;
                $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
                // Notification end
            }


            $msg = "Grade ";
            $msg .= $id ? 'updated.' : 'added.';

            return redirect()->route('exam.grade.index')->with('success', $msg);
        }

        //for get request
        $grade = Grade::find($id);

        //if grade use then can't edit it
        if($grade) {
            $haveRules = ExamRule::where('grade_id', $grade->id)->count();
            if ($haveRules) {
                return redirect()->route('exam.grade.index')->with('error', 'Can not Edit! Grade used in exam rules.');
            }
        }

        return view('backend.exam.grade.add', compact('grade'));
    }

    /**
     * rule  manage
     * @return \Illuminate\Http\Response
     */
    public function ruleIndex(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {//
            $this->validate($request, [
                'hiddenId' => 'required|integer',
            ]);
            $rules = ExamRule::findOrFail($request->get('hiddenId'));
            $rules->delete();

            //now notify the admins about this record
            $msg = "Exam rules deleted by ".auth()->user()->name;
            $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
            // Notification end

            return redirect()->route('exam.rule.index')->with('success', 'Record deleted!');
        }

        //for get request
        $rules = collect();

        $class_id = $request->query->get('class_id',0);
        $exam_id = $request->query->get('exam_id',0);

        if($class_id && $exam_id){
            $rules = ExamRule::where('class_id', $class_id)
                ->where('exam_id', $exam_id)
                ->with(['subject' => function($query){
                    $query->select('name','id');
                }])
                ->with(['grade' => function($query){
                    $query->select('name','id');
                }])
                ->with(['combineSubject' => function($query){
                    $query->select('name','id');
                }])
                ->get();
        }

        $classes = IClass::where('status', AppHelper::ACTIVE)
            ->orderBy('order','asc')
            ->pluck('name', 'id');
        $exams = Exam::where('class_id', $class_id)
            ->where('status', AppHelper::ACTIVE)
            ->pluck('name', 'id');;

        return view('backend.exam.rule.list', compact('rules', 'classes', 'exams','class_id','exam_id'));
    }

    /**
     * rule create, read manage
     * @return \Illuminate\Http\Response
     */
    public function ruleCreate(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {
            $validateRules = [
                'class_id' => 'required|integer',
                'subject_id' => 'required|integer',
                'exam_id' => 'required|integer',
                'grade_id' => 'required|integer',
                'combine_subject_id' => 'nullable|integer',
                'passing_rule' => 'required|integer',
                'total_exam_marks' => 'required|numeric',
                'over_all_pass' => 'required|numeric',
                'type' => 'required|array',
                'total_marks' => 'required|array',
                'pass_marks' => 'required|array',
            ];

            $this->validate($request, $validateRules);

            $inputs = $request->all();
            if(count($inputs['type']) !== count($inputs['total_marks'])
                || count($inputs['type']) !== count($inputs['pass_marks'])){
                return redirect()->back()->with('error', 'Marks distribution components are incomplete.');
            }
            $subject = Subject::where('id', $inputs['subject_id'])
                ->where('class_id', $inputs['class_id'])
                ->where('status', AppHelper::ACTIVE)
                ->first();
            $exam = Exam::where('id', $inputs['exam_id'])
                ->where('class_id', $inputs['class_id'])
                ->where('status', AppHelper::ACTIVE)
                ->first();
            if(!$subject || !$exam){
                return redirect()->back()->with('error', 'Subject and exam must belong to the selected class.');
            }
            $totalDistributionMarks = 0;
            foreach ($inputs['total_marks'] as $key => $totalMarks){
                $passMarks = floatval($inputs['pass_marks'][$key]);
                $totalMarks = floatval($totalMarks);
                if($passMarks > $totalMarks){
                    return redirect()->back()->with('error', 'A component passing mark cannot exceed its total mark.');
                }
                $totalDistributionMarks += $totalMarks;
            }
            if(floatval($inputs['total_exam_marks']) != $totalDistributionMarks){
                return redirect()->back()->with('error', 'The sum of component total marks must equal the exam total marks.');
            }
            if(floatval($inputs['over_all_pass']) > floatval($inputs['total_exam_marks'])){
                return redirect()->back()->with('error', 'Overall passing mark cannot exceed the exam total.');
            }

            //validation check of existing rule
            $entryExists = ExamRule::where('subject_id', $inputs['subject_id'])
                ->where('exam_id', $inputs['exam_id'])->count();
            if($entryExists){
                return redirect()->route('exam.rule.create')->with('error', 'Rule already exists for this subject and exam!');
            }

            //validation end

            $marksDistribution = [];
            foreach ($inputs['type'] as $key => $value){
                $marksDistribution[] = [
                    'type' => $value,
                    'total_marks' => $inputs['total_marks'][$key],
                    'pass_marks' => $inputs['pass_marks'][$key],
                ];
            }

            $inputs['marks_distribution'] = json_encode($marksDistribution);

            ExamRule::create($inputs);


            //now notify the admins about this record
            $msg = "Exam rule added by ".auth()->user()->name;
            $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
            // Notification end

            $msg = "New exam rule added.";
            return redirect()->route('exam.rule.create')->with('success', $msg);
        }

        //for get request
        $rule = null;
        $combine_subject = null;
        $subject_id = null;
        $passing_rule = null;
        $exam_id = null;
        $grade_id = null;

        $classes = IClass::where('status', AppHelper::ACTIVE)
            ->orderBy('order','asc')
            ->pluck('name', 'id');
        $exams = [];//Exam::where('status', AppHelper::ACTIVE)->pluck('name', 'id');
        $grades = Grade::pluck('name', 'id');
        $subjects = [];


        return view('backend.exam.rule.add', compact('rule',
            'combine_subject',
            'subject_id',
            'exam_id',
            'grade_id',
            'passing_rule',
            'classes',
            'exams',
            'grades',
            'subjects'
        ));
    }

    /**
     * rule update and edit manage
     * @return \Illuminate\Http\Response
     */
    public function ruleEdit(Request $request, $id=0){

        $rule = ExamRule::findOrFail($id);


        //for save on POST request
        if ($request->isMethod('post')) {
            $validateRules = [
                'exam_id' => 'required|integer',
                'grade_id' => 'required|integer',
                'combine_subject_id' => 'nullable|integer',
                'passing_rule' => 'required|integer',
                'total_exam_marks' => 'required|numeric',
                'over_all_pass' => 'required|numeric',
                'type' => 'required|array',
                'total_marks' => 'required|array',
                'pass_marks' => 'required|array',
            ];

            $this->validate($request, $validateRules);

            $inputs = $request->all();
            if(count($inputs['type']) !== count($inputs['total_marks'])
                || count($inputs['type']) !== count($inputs['pass_marks'])){
                return redirect()->back()->with('error', 'Marks distribution components are incomplete.');
            }
            $exam = Exam::where('id', $inputs['exam_id'])
                ->where('class_id', $rule->class_id)
                ->where('status', AppHelper::ACTIVE)
                ->first();
            if(!$exam){
                return redirect()->back()->with('error', 'Exam must belong to this class.');
            }
            $totalDistributionMarks = 0;
            foreach ($inputs['total_marks'] as $key => $totalMarks){
                $passMarks = floatval($inputs['pass_marks'][$key]);
                $totalMarks = floatval($totalMarks);
                if($passMarks > $totalMarks){
                    return redirect()->back()->with('error', 'A component passing mark cannot exceed its total mark.');
                }
                $totalDistributionMarks += $totalMarks;
            }
            if(floatval($inputs['total_exam_marks']) != $totalDistributionMarks){
                return redirect()->back()->with('error', 'The sum of component total marks must equal the exam total marks.');
            }
            if(floatval($inputs['over_all_pass']) > floatval($inputs['total_exam_marks'])){
                return redirect()->back()->with('error', 'Overall passing mark cannot exceed the exam total.');
            }
            unset($inputs['subject_id']);
            //validation end

            $marksDistribution = [];
            foreach ($inputs['type'] as $key => $value){
                $marksDistribution[] = [
                    'type' => $value,
                    'total_marks' => $inputs['total_marks'][$key],
                    'pass_marks' => $inputs['pass_marks'][$key],
                ];
            }

            $inputs['marks_distribution'] = json_encode($marksDistribution);

            $rule->fill($inputs);
            $rule->save();


            //now notify the admins about this record
            $msg = "Exam rule updated by ".auth()->user()->name;
            $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
            // Notification end

            $msg = "Exam rule updated.";
            return redirect()->route('exam.rule.index')->with('success', $msg);
        }


        $combine_subject = $rule->combine_subject_id;
        $passing_rule = $rule->passing_rule;
        $subject_id = $rule->subject_id;
        $exam_id = $rule->exam_id;
        $grade_id = $rule->grade_id;

        $subjects = Subject::where('class_id', $rule->class_id)
            ->where('status', AppHelper::ACTIVE)
            ->orderBy('order','asc')
            ->pluck('name', 'id');
        $exams = Exam::where('class_id', $rule->class_id)
            ->where('status', AppHelper::ACTIVE)
            ->pluck('name', 'id');
        $grades = Grade::pluck('name', 'id');;

        return view('backend.exam.rule.add', compact('rule',
            'combine_subject',
            'subject_id',
            'exam_id',
            'grade_id',
            'passing_rule',
            'subjects',
            'exams',
            'grades'
        ));

    }


}
