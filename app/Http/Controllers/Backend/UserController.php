<?php

namespace App\Http\Controllers\Backend;

use App\AcademicCalendarEvent;
use App\AcademicYear;
use App\Announcement;
use App\Assignment;
use App\Book;
use App\BookIssue;
use App\Employee;
use App\EnrollmentApplication;
use App\IClass;
use App\Leave;
use App\Permission;
use App\Registration;
use App\Role;
use App\StudentFeeInvoice;
use App\Subject;
use App\User;
use App\UserRole;
use App\WorkOutside;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Contracts\Hashing\Hasher as HasherContract;
use Illuminate\Auth\Events\PasswordReset as PasswordResetEvent;
use Illuminate\Support\Facades\Validator;
use App\Http\Helpers\AppHelper;
use App\Services\AuditLogger;
use App\Services\AuthenticatedLoginService;
use App\Services\LoginLockoutService;
use App\Http\Middleware\ThrottleLoginAttempts;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class UserController extends Controller
{

    protected $hasher;
    public function __construct(HasherContract $hasher)
    {
        $this->hasher = $hasher;
    }


    /**
     * Handle an authentication attempt.
     *
     * @return Response
     */
    public function login()
    {   
        return view('backend.user.login');
    }

    /**
     * Handle an authentication attempt.
     *
     * @param \Illuminate\Http\Request $request
     *
     * @return Response
     */
    public function authenticate(
        Request $request,
        LoginLockoutService $lockoutService,
        AuthenticatedLoginService $loginService
    )
    {

        //validate form
        $this->validate(
            $request, [
            'username' => 'required|string|max:255',
            'password' => 'required|string|max:255',
            ]
        );

        $username = $request->get('username');
        $password = $request->get('password');
        $remember=$request->has('remember');
        $loginKey = ThrottleLoginAttempts::keyFor($request);

        if (Auth::attempt(['username' => $username, 'password' => $password, 'status' => AppHelper::ACTIVE], $remember)) {
            $user = Auth::user();
            RateLimiter::clear($loginKey);
            $lockoutService->clear($user);

            if ($user->is_super_admin && $user->two_factor_confirmed_at && $user->two_factor_secret) {
                app(AuditLogger::class)->record('auth.two_factor_challenge_started', $user);
                Auth::logout();
                $request->session()->regenerate();
                $request->session()->put([
                    'two_factor.pending_user_id' => $user->getKey(),
                    'two_factor.remember' => $remember,
                ]);
                $request->session()->forget('two_factor.verified_user_id');

                return redirect()->route('two_factor.challenge');
            }

            return $loginService->complete($request, $user);
        }

        RateLimiter::hit($loginKey, 60);
        $account = User::where('username', $username)->first();
        $lockedUntil = $lockoutService->recordFailure((string) $username);
        app(AuditLogger::class)->record('auth.login_failed', $account, ['username' => (string) $username]);
        if ($lockedUntil) {
            app(AuditLogger::class)->record('auth.login_locked', $account, [
                'username' => (string) $username,
                'retry_after_seconds' => max(0, $lockedUntil->getTimestamp() - now()->getTimestamp()),
            ]);
        }

        return redirect()->route('login')->with('error', 'Your email/password combination was incorrect OR account disabled!');
    }


    /**
     * Handle an user logout.
     *
     * @return Response
     */
    public function logout(Request $request)
    {
        app(AuditLogger::class)->record('auth.logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'Your are now logged out!');
    }

    /**
     * Handle an user lock screen.
     *
     * @return Response
     */
    public function lock(Request $request)
    {
        $user = auth()->user();
        $username = $user->username;
        $name = $user->name;
        $photo = $user->photo;
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return view('backend.user.lock', compact('username','name','photo'));
    }

    /**
     * Handle an user forgot password.
     *
     * @return Response
     */
    public function forgot(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {
            //validate form

            $this->validate($request, [
                'email' => 'required|email',
                'captcha' => 'required|captcha'
            ]);

            $user = User::where('email', $request->get('email'))->first();
            if($user){
                try {
                    $response = $this->broker()->sendResetLink(
                        $request->only('email')
                    );
                } catch (TransportExceptionInterface $exception) {
                    Log::error('Password reset email delivery failed.', [
                        'exception' => $exception,
                    ]);
                    app(AuditLogger::class)->record('auth.password_reset_email_failed');

                    return redirect()->route('forgot')->with(
                        'error',
                        'The reset email could not be sent. Please contact the school administrator to check email delivery settings.'
                    );
                }

                if ($response !== Password::RESET_LINK_SENT) {
                    return redirect()->route('forgot')->with('error', 'Password reset link could not send! Try again later or contact support.');
                }
            }

            app(AuditLogger::class)->record('auth.password_reset_requested', $user);
            return redirect()->route('forgot')->with('success', 'If an account with that email exists, a password reset link has been sent.');


        }


        return view('backend.user.forgot');
    }


    /**
     * Get the broker to be used during password reset.
     *
     * @return \Illuminate\Contracts\Auth\PasswordBroker
     */
    public function broker()
    {
        return Password::broker();
    }

    /**
     * Handle an user reset password.
     *
     * @return Response
     */


    public function reset(Request $request, $token)
    {
        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        //for save on POST request
        if ($request->isMethod('post')) {
            //validate form

            $this->validate($request, [
                'token' => 'required',
                'email' => 'required|email',
                'password' => 'required|confirmed|min:8|max:50',
            ]);

            $status = $this->broker()->reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function ($user, $password) {
                    $attributes = [
                        'password' => $this->hasher->make($password),
                        'remember_token' => Str::random(60),
                    ];
                    foreach ([
                        'failed_login_attempts' => 0,
                        'login_failure_window_started_at' => null,
                        'locked_until' => null,
                    ] as $column => $value) {
                        if (Schema::hasColumn($user->getTable(), $column)) {
                            $attributes[$column] = $value;
                        }
                    }

                    $user->forceFill($attributes)->save();

                    event(new PasswordResetEvent($user));
                    app(AuditLogger::class)->record('auth.password_reset', $user);
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return redirect()->route('login')->with('success', 'Password successfully reset. Login now :)');
            }

            app(AuditLogger::class)->record('auth.password_reset_failed', null, ['status' => $status]);
            return redirect()->route('forgot')->with(
                'error',
                'This password reset link is invalid or expired. Please request a new reset email and use the latest link.'
            );


        }

        return view('backend.user.reset', compact('token'));
    }

    /**
     * Handle an authentication attempt.
     *
     * @return Response
     */
    public function dashboard(Request $request)
    {
        $userRoleId = session('user_role_id',0);
        $teachers = 0;
        $employee = 0;
        $students = 0;
        $subjects = 0;
        $attendanceChartPresentData = [];
        $attendanceChartAbsentData = [];
        $portalSummary = null;
        $adminInsights = null;

        $upcomingEvents = Schema::hasTable('academic_calendar_events')
            ? AcademicCalendarEvent::where('status', AppHelper::ACTIVE)
                ->whereDate('event_date', '>=', now()->toDateString())
                ->orderBy('event_date', 'asc')
                ->limit(5)
                ->get()
            : collect();

        //only admin
        if($userRoleId == AppHelper::USER_ADMIN){
            //these models records count
            [$teachers, $employee, $students, $subjects] = $this->getStatisticData();
        }

        // Student or Parent role-specific dashboard summary
        if ($userRoleId == AppHelper::USER_STUDENT) {
            $student = optional(auth()->user())->student;
            $reg = $student && Schema::hasTable('registrations')
                ? Registration::with(['class', 'section', 'acYear'])
                    ->where('student_id', $student->id)
                    ->where('status', AppHelper::ACTIVE)
                    ->orderBy('id', 'desc')
                    ->first()
                : null;
            $assignmentCount = ($reg && Schema::hasTable('assignments'))
                ? Assignment::where('academic_year_id', $reg->academic_year_id)
                    ->where('class_id', $reg->class_id)
                    ->where('status', AppHelper::ACTIVE)
                    ->count()
                : 0;
            $unpaidBalance = ($student && Schema::hasTable('student_fee_invoices'))
                ? $this->calculateOutstandingFeeBalance(StudentFeeInvoice::where('student_id', $student->id))
                : 0.0;
            $recentAnnouncements = Schema::hasTable('announcements')
                ? Announcement::where('status', AppHelper::ACTIVE)->whereIn('audience', ['ALL', 'STUDENTS'])->orderBy('published_at', 'desc')->limit(5)->get()
                : collect();

            $portalSummary = [
                'type' => 'student',
                'registration' => $reg,
                'assignmentCount' => $assignmentCount,
                'unpaidBalance' => $unpaidBalance,
                'announcements' => $recentAnnouncements,
                'upcomingEvents' => $upcomingEvents,
            ];
        } elseif ($userRoleId == AppHelper::USER_PARENTS) {
            $user = auth()->user();
            $children = ($user && Schema::hasTable('parent_student'))
                ? $user->parentStudents()->orderBy('students.name')->get()
                : collect();
            $childIds = $children->pluck('id')->all();
            $unpaidBalance = (!empty($childIds) && Schema::hasTable('student_fee_invoices'))
                ? $this->calculateOutstandingFeeBalance(StudentFeeInvoice::whereIn('student_id', $childIds))
                : 0.0;
            $recentAnnouncements = Schema::hasTable('announcements')
                ? Announcement::where('status', AppHelper::ACTIVE)->whereIn('audience', ['ALL', 'PARENTS'])->orderBy('published_at', 'desc')->limit(5)->get()
                : collect();

            $portalSummary = [
                'type' => 'parent',
                'children' => $children,
                'unpaidBalance' => $unpaidBalance,
                'announcements' => $recentAnnouncements,
                'upcomingEvents' => $upcomingEvents,
            ];
        } else {
            //attendance chart data for Admin & academic staff with student attendance access
            $authUser = auth()->user();
            if ($authUser && ($authUser->is_super_admin || $authUser->can('student_attendance.index'))) {
                [$attendanceChartPresentData, $attendanceChartAbsentData] = $this->getClassWiseTodayAttendanceCount();
            }

            $pendingAdmissions = Schema::hasTable('enrollment_applications')
                ? EnrollmentApplication::whereIn('status', ['PENDING_ADMIN_VERIFICATION', 'PENDING_REGISTRAR_PLACEMENT'])->count()
                : 0;
            $pendingLeave = Schema::hasTable('leaves')
                ? Leave::where('status', 1)->count()
                : 0;
            $pendingWorkOutside = Schema::hasTable('work_outsides')
                ? WorkOutside::where('status', WorkOutside::STATUS_PENDING)->count()
                : 0;
            $feeCollected = Schema::hasTable('student_fee_invoices')
                ? (float) StudentFeeInvoice::sum('paid_amount')
                : 0.0;
            $feeOutstanding = Schema::hasTable('student_fee_invoices')
                ? $this->calculateOutstandingFeeBalance(StudentFeeInvoice::query())
                : 0.0;

            $librarySummary = null;
            if ((int) $userRoleId === AppHelper::USER_LIBRARIAN) {
                $booksCount = Schema::hasTable('books') ? Book::count() : 0;
                $activeIssuesCount = Schema::hasTable('book_issues')
                    ? BookIssue::where('status', 'ISSUED')->count()
                    : 0;
                $overdueIssuesCount = Schema::hasTable('book_issues')
                    ? BookIssue::where('status', 'ISSUED')->whereDate('due_date', '<', now()->toDateString())->count()
                    : 0;
                $librarySummary = [
                    'booksCount' => $booksCount,
                    'activeIssuesCount' => $activeIssuesCount,
                    'overdueIssuesCount' => $overdueIssuesCount,
                ];
            }

            $receptionistSummary = null;
            if ((int) $userRoleId === AppHelper::USER_RECEPTIONIST) {
                $activeStudentsCount = Schema::hasTable('registrations')
                    ? Registration::where('status', AppHelper::ACTIVE)->count()
                    : 0;
                $activeTeachersCount = Schema::hasTable('employees')
                    ? Employee::where('role_id', AppHelper::USER_TEACHER)->where('status', AppHelper::ACTIVE)->count()
                    : 0;
                $receptionistSummary = [
                    'studentsCount' => $activeStudentsCount,
                    'teachersCount' => $activeTeachersCount,
                    'upcomingEventsCount' => $upcomingEvents->count(),
                ];
            }

            $registrarSummary = null;
            if ((int) $userRoleId === AppHelper::USER_REGISTRAR) {
                $activeStudentsCount = Schema::hasTable('registrations')
                    ? Registration::where('status', AppHelper::ACTIVE)->count()
                    : 0;
                $clearancesCount = Schema::hasTable('student_clearances')
                    ? DB::table('student_clearances')->whereNull('deleted_at')->count()
                    : 0;
                $registrarSummary = [
                    'pendingAdmissions' => $pendingAdmissions,
                    'studentsCount' => $activeStudentsCount,
                    'clearancesCount' => $clearancesCount,
                    'upcomingEventsCount' => $upcomingEvents->count(),
                ];
            }

            $accountantSummary = null;
            if ((int) $userRoleId === AppHelper::USER_ACCOUNTANT) {
                $unpaidInvoicesCount = Schema::hasTable('student_fee_invoices') && Schema::hasColumn('student_fee_invoices', 'status')
                    ? StudentFeeInvoice::whereIn('status', ['UNPAID', 'PARTIAL'])->count()
                    : 0;
                $draftPayrollRunsCount = Schema::hasTable('payroll_runs') && Schema::hasColumn('payroll_runs', 'status')
                    ? DB::table('payroll_runs')->where('status', 'DRAFT')->whereNull('deleted_at')->count()
                    : 0;
                $accountantSummary = [
                    'feeCollected' => round($feeCollected, 2),
                    'feeOutstanding' => round($feeOutstanding, 2),
                    'unpaidInvoicesCount' => $unpaidInvoicesCount,
                    'draftPayrollRunsCount' => $draftPayrollRunsCount,
                ];
            }

            $setupChecklist = null;
            if ((int) $userRoleId === AppHelper::USER_ADMIN) {
                $activeYearCount = Schema::hasTable('academic_years')
                    ? AcademicYear::where('status', AppHelper::ACTIVE)->count()
                    : 0;
                $classCount = Schema::hasTable('i_classes') ? IClass::count() : 0;
                $sectionCount = Schema::hasTable('sections') ? DB::table('sections')->whereNull('deleted_at')->count() : 0;
                $subjectCount = Schema::hasTable('subjects') ? Subject::count() : 0;
                if ($activeYearCount === 0 || $classCount === 0) {
                    $setupChecklist = [
                        'hasActiveYear' => $activeYearCount > 0,
                        'hasClasses' => $classCount > 0,
                        'hasSections' => $sectionCount > 0,
                        'hasSubjects' => $subjectCount > 0,
                    ];
                }
            }

            $adminInsights = [
                'pendingAdmissions' => $pendingAdmissions,
                'pendingLeave' => $pendingLeave,
                'pendingWorkOutside' => $pendingWorkOutside,
                'feeCollected' => round($feeCollected, 2),
                'feeOutstanding' => round($feeOutstanding, 2),
                'upcomingEvents' => $upcomingEvents,
                'library' => $librarySummary,
                'receptionist' => $receptionistSummary,
                'registrar' => $registrarSummary,
                'accountant' => $accountantSummary,
                'setupChecklist' => $setupChecklist,
            ];
        }

        return view('backend.user.dashboard', compact(
            'teachers',
            'employee',
            'students',
            'subjects',
            'userRoleId',
            'attendanceChartPresentData',
            'attendanceChartAbsentData',
            'portalSummary',
            'adminInsights'
        ));
    }

    /**
     * Compute outstanding ETB balance across real (net_amount/paid_amount) and legacy schemas.
     */
    private function calculateOutstandingFeeBalance($query): float
    {
        if (Schema::hasColumn('student_fee_invoices', 'net_amount')
            && Schema::hasColumn('student_fee_invoices', 'paid_amount')) {
            if (Schema::hasColumn('student_fee_invoices', 'status')) {
                $query->whereIn('status', ['UNPAID', 'PARTIAL']);
            }

            return (float) $query->get(['net_amount', 'paid_amount'])->sum('balance');
        }

        if (Schema::hasColumn('student_fee_invoices', 'balance')) {
            return (float) $query->where('balance', '>', 0)->sum('balance');
        }

        return 0.0;
    }

    /**
     * Handle an authentication attempt.
     *
     * @return Response
     */
    public function profile(Request $request)
    {

        $isPost = false;

        $user = User::where('id',auth()->user()->id)->with('role')->first();


        $userRole = Role::where('id',$user->role->role_id)->first();


        if ($request->isMethod('post')) {
            $isPost = true;
            //validate form
            $this->validate($request, [
                'username' => 'required|min:5',
                'email' => 'required|email',
                'name' => 'required|min:5|max:255',
                'phone_no' => 'nullable|max:15',
                'photo' => 'nullable|image|mimes:jpeg,jpg,png|max:2048',
            ]);
            $isExists = false;
            $oldUsername = $user->username;
            $oldEmail = $user->email;
            $newUserName = $request->get('username');
            $newEmail = $request->get('email');
            if($oldUsername != $newUserName){
                $existUsers = User::where('username',$newUserName)->count();
                if($existUsers){
                    session()->flash('error', 'Username already exists for another account!');
                    $isExists = true;
                }

            }

            if($oldEmail != $newEmail){
                $existUsers = User::where('email',$newEmail)->count();
                if($existUsers){
                    session()->flash('error', 'Email already exists for another account!');
                    $isExists = true;
                }

            }

            if(!$isExists){
                $oldPhotoPath = $user->photo;
                $newPhotoPath = null;
                if ($request->hasFile('photo')) {
                    $newPhotoPath = $request->file('photo')->store('profile_photos', 'public');
                    if (!$newPhotoPath) {
                        return redirect()->route('profile')->with('error', 'Unable to save profile photo.');
                    }
                    $user->photo = $newPhotoPath;
                }

                $user->name = $request->get('name');
                $user->phone_no = $request->get('phone_no','');
                $user->email = $newEmail;
                $user->username = $newUserName;
                if (!$user->save()) {
                    if ($newPhotoPath) {
                        Storage::disk('public')->delete($newPhotoPath);
                    }
                    return redirect()->route('profile')->with('error', 'Unable to update profile.');
                }

                if ($oldPhotoPath && $newPhotoPath) {
                    Storage::disk('public')->delete($oldPhotoPath);
                }

                return redirect()->route('profile')->with('success', 'Profile updated.');

            }

        }

        return view('backend.user.profile', compact('user','isPost', 'userRole'));
    }/**


     * Handle an authentication attempt.
     *
     * @return Response
     */
    public function changePassword(Request $request)
    {

        if ($request->isMethod('post')) {
            Validator::extend('old_password', function ($attribute, $value, $parameters, $validator) {
                return Hash::check($value, current($parameters));
            });
            $messages = [
                'old_password.old_password' => 'Old passord doesn\'t match!',

            ];

            $user = auth()->user();
            //validate form
            $this->validate($request, [
                'old_password' => 'required|min:6|max:50|old_password:'.$user->password,
                'password' => 'required|confirmed|min:8|max:50',
            ], $messages);

            $user->password = bcrypt($request->get('password'));
            $user->remember_token = null;
            $user->save();
            Auth::logout();
            $request->session()->forget([
                'user_session_sha1',
                'user_role_id',
                'two_factor.verified_user_id',
            ]);
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->with('success', 'Password successfully change. Login now :)');


        }
        return view('backend.user.change_password');
    }


    private function canManageAdminRole(): bool
    {
        return (bool) optional(auth()->user())->is_super_admin;
    }

    private function assignableRoles()
    {
        $query = Role::query();
        if (!$this->canManageAdminRole()) {
            $query->where('id', '<>', AppHelper::USER_ADMIN);
        }

        return $query->pluck('name', 'id');
    }

    private function findManageableUserWithRole($id)
    {
        $query = User::rightJoin('user_roles', 'users.id', '=', 'user_roles.user_id')
            ->where('users.id', $id)
            ->select('users.*', 'user_roles.role_id');

        if (!$this->canManageAdminRole()) {
            $query->where('user_roles.role_id', '<>', AppHelper::USER_ADMIN);
        }

        return $query->first();
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $selectedRole = trim((string) $request->query('role', ''));
        $roles = Role::where('id', '<>', AppHelper::USER_ADMIN)->pluck('name', 'id');

        if ($selectedRole === 'staff') {
            $roleLabel = __('backend.other_staff');
        } elseif ($selectedRole !== '' && ctype_digit($selectedRole) && isset($roles[(int) $selectedRole])) {
            $roleLabel = $roles[(int) $selectedRole];
        } else {
            $selectedRole = '';
            $roleLabel = '';
        }

        $users = User::nonAdminWithRole($selectedRole)
            ->select('users.*', 'roles.name as role')
            ->get();

        return view('backend.user.list', compact('users', 'selectedRole', 'roleLabel'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        $roles = $this->assignableRoles();
        $user = null;
        $requestedRole = (int) $request->query('role', 0);
        $role = ($requestedRole > AppHelper::USER_ADMIN && isset($roles[$requestedRole])) ? $requestedRole : null;

        return view('backend.user.add', compact('roles', 'user', 'role'));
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
                'name' => 'required|min:5|max:255',
                'email' => 'required|email|max:255|unique:users,email',
                'username' => 'required|min:5|max:255|unique:users,username',
                'password' => 'required|min:8|max:50',
                'phone_no' => 'nullable|max:15',
                'role_id' => 'required|numeric',

            ]
        );
        AppHelper::assertUniquePersonName((string) $request->get('name'));

        $data = $request->all();

        if($data['role_id'] == AppHelper::USER_ADMIN && !$this->canManageAdminRole()){
            return redirect()->route('user.create')->with("error",'Do not mess with the system!!!');

        }

        DB::beginTransaction();
        try {
            //now create user
            $user = User::create(
                [
                    'name' => $data['name'],
                    'username' => $request->get('username'),
                    'email' => $data['email'],
                    'phone_no' => $data['phone_no'],
                    'password' => bcrypt($request->get('password')),
                    'remember_token' => null,
                ]
            );
            //now assign the user to role
            UserRole::create(
                [
                    'user_id' => $user->id,
                    'role_id' => $data['role_id']
                ]
            );

            DB::commit();
            if ($user->email) {
                $user->sendEmailVerificationNotification();
            }


            //now notify the admins about this record
             $msg = $data['name']." user added by ".auth()->user()->name;
             $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
            // Notification end

            return redirect()->route('user.create')->with('success', 'User added!');


        }
        catch(\Exception $e){
            DB::rollback();
            $message = str_replace(array("\r", "\n","'","`"), ' ', $e->getMessage());
            return redirect()->route('user.create')->with("error",$message);
        }

    }


    /**
     * Display the specified resource.
     *
     * @param  \App\Item  $item
     * @return \Illuminate\Http\Response
     */
//    public function show($id)
//    {
//        $user = User::rightJoin('user_roles', 'users.id', '=', 'user_roles.user_id')
//            ->where('user_roles.role_id', '<>', AppHelper::USER_ADMIN)
//            ->where('users.id', $id)
//            ->first();
//        if(!$user){
//            abort(404);
//        }
//
//        return view('backend.user.view', compact('teacher'));
//
//
//    }


    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Item  $item
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $user = $this->findManageableUserWithRole($id);

        if(!$user){
            abort(404);
        }


        $roles = $this->assignableRoles();
        $role = $user->role_id;

        return view('backend.user.add', compact('user','roles','role'));

    }


    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Item  $item
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $user = $this->findManageableUserWithRole($id);

        if(!$user){
            abort(404);
        }
        //validate form
        $this->validate($request, [
        'name' => 'required|min:5|max:255',
        'email' => 'required|email|max:255|unique:users,email,'.$user->id,
        'role_id' => 'required|numeric',
         'phone_no' => 'nullable|max:15',

        ]);

        if($request->get('role_id') == AppHelper::USER_ADMIN && !$this->canManageAdminRole()){
            return redirect()->route('user.index')->with("error",'Do not mess with the system!!!');

        }

        $linkedStudentId = \App\Student::where('user_id', $user->id)->value('id');
        $linkedEmployeeId = Employee::where('user_id', $user->id)->value('id');
        AppHelper::assertUniquePersonName(
            (string) $request->get('name'),
            $linkedStudentId ? (int) $linkedStudentId : null,
            $linkedEmployeeId ? (int) $linkedEmployeeId : null,
            (int) $user->id
        );


        $data['name'] = $request->get('name');
        $data['email'] = $request->get('email');
        $data['phone_no'] = $request->get('phone_no');
        $emailChanged = $user->email !== $data['email'];
        $user->fill($data);
        $user->save();
        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        if($user->role_id != $request->get('role_id')){
            DB::table('user_roles')->where('user_id', $user->id)->update([
                'role_id' => $request->get('role_id'),
                'updated_at' => Carbon::now(),
                'updated_by' => auth()->user()->id
            ]);
        }

        return redirect()->route('user.index')->with('success', 'User updated!');


    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Item  $item
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {

         $user =  User::findOrFail($id);

        if($user->id == auth()->user()->id){
            return redirect()->route('user.index')->with('error', 'You can\'t update yourself!');

        }

         $userRole = UserRole::where('user_id', $user->id)->first();
         if($userRole && $userRole->role_id == AppHelper::USER_ADMIN && !$this->canManageAdminRole()){
             return redirect()->route('user.index')->with('error', 'Don not mess with the system');

         }

         $message = "Something went wrong!";
        DB::beginTransaction();
        try {

            DB::table('user_roles')->where('user_id', $user->id)->update([
                'deleted_by' => auth()->user()->id,
                'deleted_at' => Carbon::now()
            ]);

            //delink related child record
            //employee and student
            $user->employee()->update(['user_id' => null]);
            $user->student()->update(['user_id' => null]);

            $user->delete();

            DB::commit();

            //now notify the admins about this record
            $msg = $user->name." user deleted by ".auth()->user()->name;
            $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
            // Notification end

            //flash this user permission cache
            Cache::forget('permission'.$user->id);
            Cache::forget('roles'.$user->id);

            return redirect()->route('user.index')->with('success', 'User deleted.');


        }
        catch(\Exception $e){
            DB::rollback();
            $message = str_replace(array("\r", "\n","'","`"), ' ', $e->getMessage());
        }

        return redirect()->route('user.index')->with("error",$message);



    }

    /**
     * status change
     * @return mixed
     */
    public function changeStatus(Request $request, $id=0)
    {

        $user =  User::findOrFail($id);

        if(!$user){
            return [
                'success' => false,
                'message' => 'Record not found!'
            ];
        }

        if($user->id == auth()->user()->id){
            return [
                'success' => false,
                'message' => 'You can\'t change your own status!'
            ];

        }

        $userRole = UserRole::where('user_id', $user->id)->first();

        if($userRole && $userRole->role_id == AppHelper::USER_ADMIN && !$this->canManageAdminRole()){
            return [
                'success' => false,
                'message' => 'Don not mess with the system!'
            ];

        }

        $user->status = (string)$request->get('status');
        $user->force_logout = (int)$request->get('status') ? 0 : 1;
        $user->save();

        //flash this user permission cache
        Cache::forget('permission'.$user->id);
        Cache::forget('roles'.$user->id);

        return [
            'success' => true,
            'message' => 'Status updated.'
        ];

    }


    /**
     * update permission
     * @return mixed
     */
    public function updatePermission(Request $request, $id)
    {
        $user =  User::findOrFail($id);
        if($user->id == auth()->user()->id){
            return redirect()->route('user.index')->with('error', 'You can\'t update your permission!');

        }

        $userRole = UserRole::where('user_id', $user->id)->first();

        if($userRole && $userRole->role_id == AppHelper::USER_ADMIN && !$this->canManageAdminRole()){
            return redirect()->route('user.index')->with('error', 'Don not mess with the system.');

        }

        //for save on POST request
        if ($request->isMethod('post')) {

            $permissionList = $request->get('permissions', []);

            $message = "Something went wrong!";
            DB::beginTransaction();
            try {

            //now delete previous permissions
            DB::table('users_permissions')->where('user_id', $user->id)->update([
                'deleted_by' => auth()->user()->id,
                'deleted_at' => Carbon::now()
            ]);

            //then insert new permissions
            $userPermissions = $this->proccessInputPermissions($permissionList, 'user_id', $user->id, auth()->user()->id);
            DB::table('users_permissions')->insert($userPermissions);

            DB::commit();
            app(AuditLogger::class)->record('user.permissions_updated', $user, [
                'permission_count' => count($permissionList),
            ]);

                //now notify the admins about this record
                $msg = $user->name." user permission updated by ".auth()->user()->name;
                $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
                // Notification end

                //flush the permission cache also other cache
                Cache::flush();

            return redirect()->route('user.index')->with('success', 'User Permission Updated.');

            }
            catch(\Exception $e){
                DB::rollback();
                $message = str_replace(array("\r", "\n","'","`"), ' ', $e->getMessage());
            }

            return redirect()->route('user.index')->with('error', $message);
        }



        $userPermissions = DB::table('users_permissions')->where('user_id', $user->id)
            ->whereNull('deleted_at')->pluck('permission_id')->toArray();

        $permissions = Permission::select('id','name','group')
            ->whereNotIn('group',['Administration', 'Administration Exclusive', 'Common'])
            ->orderBy('group','asc')->get();

        $permissionList = $this->formatPermissions($permissions, $userPermissions);

        return view('backend.user.permission', compact('permissionList', 'user'));

    }




    /**
     * role manage
     * @param $request
     * @param $id
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function roles(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {

            $this->validate($request, [
                'hiddenId' => 'required|integer',
            ]);

            $id = $request->get('hiddenId',0);
            $role = Role::findOrFail($id);

            if(!$role->deletable){
                return redirect()->route('user.role_index')->with('error', 'You can\'t delete this role?');
            }

            //check if this role has active user
            $users = UserRole::where('role_id', $role->id)->count();
            if($users){
                return redirect()->route('user.role_index')->with('error', 'Role has users, So can\'t delete it!');
            }


            $message = "Something went wrong!";
            DB::beginTransaction();
            try {

                DB::table('roles_permissions')->where('role_id', $id)->update([
                    'deleted_by' => auth()->user()->id,
                    'deleted_at' => Carbon::now()
                ]);

                $role->delete();

                DB::commit();

                //now notify the admins about this record
                $msg = $role->name." role deleted by ".auth()->user()->name;
                $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
                // Notification end

                //flush the permission cache also other cache
                Cache::flush();

                return redirect()->route('user.role_index')->with('success', 'Role deleted!');

            }
            catch(\Exception $e){
                DB::rollback();
                $message = str_replace(array("\r", "\n","'","`"), ' ', $e->getMessage());
            }



            return redirect()->route('user.role_index')->with('error', $message);
        }

        //for get request
        $roles = Role::get();

        return view('backend.role.list', compact('roles'));
    }

    /**
     * role create
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function roleCreate(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {
            $this->validate($request, [
                'name' => 'required|min:4|max:255|unique:roles',
            ]);


            $role = Role::create([
                'name' => $request->get('name')
            ]);


            $permissionList = $request->get('permissions', []);

            $rolePermissions = $this->proccessInputPermissions(
                is_array($permissionList) ? $permissionList : [],
                'role_id',
                $role->id,
                auth()->user()->id
            );
            if (!empty($rolePermissions)) {
                DB::table('roles_permissions')->insert($rolePermissions);
            }
            //now notify the admins about this record
            $msg = $request->get('name')." role created by ".auth()->user()->name;
            $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
            // Notification end

            //flush the permission cache also other cache
            Cache::flush();

            return redirect()->route('user.role_index')->with('success', 'Role Created.');
        }


       $permissions = Permission::select('id','name','group')
           ->whereNotIn('group',['Administration', 'Administration Exclusive', 'Common'])
           ->orderBy('group','asc')->get();

        $permissionList = $this->formatPermissions($permissions);
        $role = null;

        return view('backend.role.add', compact('permissionList', 'role'));
    }

    /**
     * role create
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function roleUpdate(Request $request, $id)
    {
        if($id == AppHelper::USER_ADMIN && !auth()->user()->is_super_admin){
            return redirect()->route('user.role_index')->with('error', 'Don not mess with the system');
        }

        //collect role info and permissions
        $role = Role::findOrFail($id);

        //for save on POST request
        if ($request->isMethod('post')) {

            $permissionList = $request->get('permissions', []);

            $message = "Something went wrong!";
            DB::beginTransaction();
            try {

                //now delete previous permissions
                DB::table('roles_permissions')->where('role_id', $id)->update([
                    'deleted_by' => auth()->user()->id,
                    'deleted_at' => Carbon::now()
                ]);

                //then insert new permissions
                $rolePermissions = $this->proccessInputPermissions(
                    $permissionList,
                    'role_id',
                    $role->id,
                    auth()->user()->id,
                    (int) $id === AppHelper::USER_ADMIN && (bool) auth()->user()->is_super_admin
                );
                if (!empty($rolePermissions)) {
                    DB::table('roles_permissions')->insert($rolePermissions);
                }

                DB::commit();
                app(AuditLogger::class)->record('role.permissions_updated', $role, [
                    'permission_count' => count($permissionList),
                ]);

                //now notify the admins about this record
                $msg = $role->name." role updated by ".auth()->user()->name;
                $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
                // Notification end

                //flush the permission cache also other cache
                Cache::flush();

                return redirect()->route('user.role_index')->with('success', 'Role Permission Updated.');

            }
            catch(\Exception $e){
                DB::rollback();
                $message = str_replace(array("\r", "\n","'","`"), ' ', $e->getMessage());
            }

            return redirect()->route('user.role_index')->with('error', $message);
        }


        $rolePermissions = DB::table('roles_permissions')->where('role_id', $role->id)->whereNull('deleted_at')->pluck('permission_id')->toArray();


        $excludePermissionGroups = ['Administration', 'Administration Exclusive', 'Common'];
        if($id == AppHelper::USER_ADMIN){
            $excludePermissionGroups = ['Common'];
        }
        $permissions = Permission::select('id','name','group')
            ->whereNotIn('group', $excludePermissionGroups)
            ->orderBy('group','asc')->get();

        $permissionList = $this->formatPermissions($permissions, $rolePermissions);

        return view('backend.role.add', compact('permissionList', 'role'));
    }

    private function formatPermissions($permissions, $rolePermissions = null){
        //now build the structure to view on blade
        //$permissionList[group_name][module_name][permission_verb][permission_ids]
        $permissionList = [];
        $standardVerbs = ['Create', 'Edit', 'View', 'Delete'];

        // First pass: collect module names that have standard CRUD verbs in each group
        $crudModulesByGroup = [];
        foreach ($permissions as $permission) {
            $namePart = preg_split("/\s+(?=\S*+$)/", $permission->name);
            $mod = $namePart[0] ?? $permission->name;
            $v = $namePart[1] ?? '';
            if (in_array($v, $standardVerbs, true)) {
                $crudModulesByGroup[$permission->group][$mod] = true;
            }
        }

        foreach ($permissions as $permission){
            $namePart = preg_split("/\s+(?=\S*+$)/", $permission->name);
            $mod = $namePart[0] ?? $permission->name;
            $verb = $namePart[1] ?? '';
            $isChecked = $rolePermissions ? (in_array($permission->id, $rolePermissions) ? 1 : 0) : 0;

            if (in_array($verb, $standardVerbs, true)) {
                $permissionList[$permission->group][$mod][$verb]['ids'][] = $permission->id;
                $permissionList[$permission->group][$mod][$verb]['checked'] =
                    !empty($permissionList[$permission->group][$mod][$verb]['checked']) || $isChecked ? 1 : 0;
            } else {
                // Attach to existing CRUD row if it matches (e.g. Work Outside -> Approve),
                // otherwise keep the full readable permission name as the row title.
                $hasCrudRow = !empty($crudModulesByGroup[$permission->group][$mod]);
                $rowTitle = $hasCrudRow ? $mod : $permission->name;
                $actionLabel = $hasCrudRow ? ($verb ?: 'Allow') : 'Allow';

                $permissionList[$permission->group][$rowTitle]['Actions'][$actionLabel]['ids'][] = $permission->id;
                $permissionList[$permission->group][$rowTitle]['Actions'][$actionLabel]['label'] = $actionLabel;
                $permissionList[$permission->group][$rowTitle]['Actions'][$actionLabel]['full_name'] = $permission->name;
                $permissionList[$permission->group][$rowTitle]['Actions'][$actionLabel]['checked'] =
                    !empty($permissionList[$permission->group][$rowTitle]['Actions'][$actionLabel]['checked']) || $isChecked ? 1 : 0;
            }
        }

        return $permissionList;
    }

    private function proccessInputPermissions($permissionList, $type, $roleOrUserId, $loggedInUser, bool $allowAdminGroups = false){

        $rolePermissions = [];

        $now = Carbon::now(config('app.timezone', 'Africa/Addis_Ababa'));

        $excludedGroups = $allowAdminGroups
            ? ['Common']
            : ['Administration', 'Administration Exclusive', 'Common'];

        $allowedIds = Permission::whereNotIn('group', $excludedGroups)
            ->pluck('id')
            ->toArray();

        $seenPermissionIds = [];
        if(!empty($permissionList) && count($permissionList)) {

            foreach ($permissionList as $permissions) {
                $permissions = explode(',', $permissions);
                foreach ($permissions as $permission) {
                    $permissionId = (int) trim($permission);
                    if (!in_array($permissionId, $allowedIds, true) || isset($seenPermissionIds[$permissionId])) {
                        continue;
                    }
                    $seenPermissionIds[$permissionId] = true;
                    $rolePermissions[] = [
                        $type => $roleOrUserId,
                        'permission_id' => $permissionId,
                        'created_at' => $now,
                        'updated_at' => $now,
                        'created_by' => $loggedInUser,
                        'updated_by' => $loggedInUser,
                    ];
                }
            }


        }

        //now add common permissions
        $permissions = Permission::select('id')->where('group', 'Common')->get();
        foreach ($permissions as $permission) {
            if (isset($seenPermissionIds[$permission->id])) {
                continue;
            }
            $seenPermissionIds[$permission->id] = true;
            $rolePermissions[] = [
                $type => $roleOrUserId,
                'permission_id' => $permission->id,
                'created_at' => $now,
                'updated_at' => $now,
                'created_by' => $loggedInUser,
                'updated_by' => $loggedInUser,
            ];
        }

        return $rolePermissions;
    }

   /**
    *  Dashboard data helper methods
    */
   private function getAcademicYearForDashboard() {
       $academicYearId = 0;
       if (AppHelper::getInstituteCategory() == 'college') {
           $academicYearInfo = AcademicYear::where('status', AppHelper::ACTIVE)
               ->where('title', config('app.dashboard_student_count_default_academic_year', date('Y')))->first();
           if ($academicYearInfo) {
               $academicYearId = $academicYearInfo->id;
           }
       } else {
           $academicYearId = AppHelper::getAcademicYear();
       }

       return $academicYearId;
   }

   private function getStatisticData() {
       $teachers = Cache::rememberForever('teacherCount' , function () {
           return   Employee::where('status', AppHelper::ACTIVE)->where('role_id', AppHelper::EMP_TEACHER)->count();
       });

       $employee = Cache::rememberForever('employeeCount' , function () {
           return Employee::where('status', AppHelper::ACTIVE)->count();
       });
       $academicYearId = $this->getAcademicYearForDashboard();
       $students = Cache::rememberForever('studentCount' , function () use($academicYearId) {
           return Registration::where('status', AppHelper::ACTIVE)
               ->where('academic_year_id', $academicYearId)
               ->count();
       });
       $subjects = Cache::rememberForever('SubjectCount' , function () {
           return Subject::where('status', AppHelper::ACTIVE)->count();
       });

       return [$teachers, $employee, $students, $subjects];
   }

   private function getClassWiseTodayAttendanceCount() {
       $academicYearId = $this->getAcademicYearForDashboard();
       $iclasses = Cache::rememberForever('student_attendance_count' , function () use($academicYearId) {
           return  IClass::where('status', AppHelper::ACTIVE)
               ->with(['attendance' => function ($query) use ($academicYearId) {
                   $query->selectRaw('class_id,present,count(registration_id) as total')
                       ->where('academic_year_id', $academicYearId)
                       ->whereDate('attendance_date', date('Y-m-d'))
//                        ->whereDate('attendance_date', '2019-03-02')
                       ->groupBy('class_id', 'present');
               }])
               ->select('id', 'name')
               ->orderBy('order','asc')
               ->get();
       });

       $attendanceChartPresentData = [];
       $attendanceChartAbsentData = [];
       foreach ($iclasses as $iclass) {
           $attendanceChartPresentData[$iclass->name] = 0;
           $attendanceChartAbsentData[$iclass->name] = 0;
           foreach ($iclass->attendance as $attendanceSummary) {
               if ($attendanceSummary->present == "Present") {
                   $attendanceChartPresentData[$iclass->name] = $attendanceSummary->total;
               } else {
                   $attendanceChartAbsentData[$iclass->name] = $attendanceSummary->total;

               }
           }
       }

       return [$attendanceChartPresentData, $attendanceChartAbsentData];
   }

}
