<?php

namespace Tests\Feature;

use App\AcademicCalendarEvent;
use App\AcademicYear;
use App\Employee;
use App\EnrollmentApplication;
use App\Exam;
use App\Http\Controllers\Backend\DocumentController;
use App\Http\Controllers\Backend\MarkController;
use App\Http\Controllers\Backend\PublicAdmissionsController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Helpers\AppHelper;
use App\IClass;
use App\Mark;
use App\NotificationTemplate;
use App\Registration;
use App\Result;
use App\Role;
use App\Section;
use App\Services\AdmissionsService;
use App\Services\FeeReminderService;
use App\Student;
use App\StudentFeeInvoice;
use App\Subject;
use App\User;
use App\UserRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EthiopianUnexposedAndRemainingFeaturesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        $schema = Schema::connection('sqlite');

        $schema->create('app_metas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('meta_key');
            $table->text('meta_value')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->boolean('deletable')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone_no')->nullable();
            $table->boolean('status')->default(true);
            $table->boolean('is_super_admin')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('user_roles', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('role_id');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slug');
            $table->string('name')->nullable();
            $table->string('group')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('roles_permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('role_id');
            $table->unsignedInteger('permission_id');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('academic_years', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('previous_year_id')->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('i_classes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->integer('numeric_value');
            $table->integer('order')->default(0);
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('sections', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->unsignedInteger('class_id');
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('subjects', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('code')->nullable();
            $table->unsignedInteger('class_id');
            $table->boolean('exclude_in_result')->default(false);
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('exams', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->unsignedInteger('class_id');
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('grades', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->text('rules')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('students', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('name');
            $table->string('dob')->nullable();
            $table->unsignedTinyInteger('gender')->default(1);
            $table->string('student_code')->nullable();
            $table->string('nationality', 50)->default('Ethiopian');
            $table->string('email')->nullable();
            $table->string('phone_no')->nullable();
            $table->string('permanent_address')->nullable();
            $table->string('father_phone_no')->nullable();
            $table->string('mother_phone_no')->nullable();
            $table->string('guardian_phone_no')->nullable();
            $table->string('photo')->nullable();
            $table->string('lifecycle_status')->default('ACTIVE');
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('academic_records', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('registration_id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id')->nullable();
            $table->integer('grade_level');
            $table->string('final_result')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('regi_no');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('section_id');
            $table->unsignedInteger('academic_year_id');
            $table->integer('roll_no')->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('marks', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('section_id');
            $table->unsignedInteger('registration_id');
            $table->unsignedInteger('exam_id');
            $table->unsignedInteger('subject_id');
            $table->text('marks')->nullable();
            $table->decimal('total_marks', 8, 2)->default(0);
            $table->string('grade', 10)->default('A');
            $table->decimal('point', 5, 2)->default(4.0);
            $table->string('present', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('results', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('registration_id');
            $table->unsignedInteger('exam_id');
            $table->decimal('total_marks', 8, 2);
            $table->string('grade', 10);
            $table->decimal('point', 5, 2);
            $table->integer('subject_fail_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('employees', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedInteger('role_id')->default(AppHelper::USER_TEACHER);
            $table->string('id_card')->nullable();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone_no')->nullable();
            $table->string('address')->nullable();
            $table->string('joining_date')->nullable();
            $table->string('qualification')->nullable();
            $table->unsignedTinyInteger('gender')->default(1);
            $table->unsignedTinyInteger('shift')->default(1);
            $table->string('photo')->nullable();
            $table->unsignedTinyInteger('designation')->default(9);
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('enrollment_applications', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('previous_academic_year_id')->nullable();
            $table->unsignedInteger('previous_registration_id')->nullable();
            $table->unsignedInteger('student_id')->nullable();
            $table->integer('target_grade');
            $table->string('entry_type');
            $table->string('status');
            $table->string('name');
            $table->date('dob')->nullable();
            $table->string('gender')->nullable();
            $table->string('nationality')->nullable();
            $table->string('email')->nullable();
            $table->string('phone_no')->nullable();
            $table->string('permanent_address')->nullable();
            $table->string('ministry_exam_registration_no')->nullable();
            $table->string('grade8_certificate_path')->nullable();
            $table->string('previous_school')->nullable();
            $table->date('certificate_issue_date')->nullable();
            $table->string('transfer_document_path')->nullable();
            $table->boolean('is_readmission_case')->default(false);
            $table->string('readmission_reason')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('student_fee_invoices', function (Blueprint $table) {
            $table->increments('id');
            $table->string('invoice_no')->unique();
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('registration_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('fee_category_id')->nullable();
            $table->string('title');
            $table->decimal('gross_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('UNPAID');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('parent_student', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('parent_user_id');
            $table->unsignedInteger('student_id');
            $table->string('relationship')->default('Guardian');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        $schema->create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        $schema->create('notification_templates', function (Blueprint $table) {
            $table->increments('id');
            $table->string('template_key')->unique();
            $table->string('name');
            $table->string('amharic_name')->nullable();
            $table->string('channel')->default('both');
            $table->string('subject')->nullable();
            $table->text('body_en');
            $table->text('body_am')->nullable();
            $table->string('available_variables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('academic_calendar_events', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id')->nullable();
            $table->string('title');
            $table->string('title_am')->nullable();
            $table->string('category')->default('SCHOOL_EVENT');
            $table->date('event_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_holiday')->default(false);
            $table->boolean('is_ethiopian_holiday')->default(false);
            $table->text('description')->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('leaves', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('employee_id');
            $table->unsignedTinyInteger('leave_type')->default(1);
            $table->date('leave_date');
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('work_outsides', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('employee_id');
            $table->date('work_date');
            $table->string('duty_type');
            $table->string('destination');
            $table->unsignedTinyInteger('status')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('sms_gateway_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->string('account_sid')->nullable();
            $table->text('auth_token')->nullable();
            $table->string('from_number')->nullable();
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });

        $schema->create('system_audit_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('actor_id')->nullable();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->string('subject_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Cache::flush();

        foreach ([
            AppHelper::USER_ADMIN => 'Admin',
            AppHelper::USER_TEACHER => 'Teacher',
            AppHelper::USER_STUDENT => 'Student',
            AppHelper::USER_PARENTS => 'Parents',
        ] as $id => $name) {
            DB::table('roles')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }

        $prevYear = AcademicYear::create([
            'title' => '2018 E.C.',
            'start_date' => '2025-09-11',
            'end_date' => '2026-07-05',
            'status' => AppHelper::ACTIVE,
        ]);

        $year = AcademicYear::create([
            'title' => '2019 E.C.',
            'start_date' => '2026-09-11',
            'end_date' => '2027-07-05',
            'status' => AppHelper::ACTIVE,
        ]);
        DB::table('academic_years')->where('id', $year->id)->update(['previous_year_id' => $prevYear->id]);

        DB::table('app_metas')->insert([
            ['meta_key' => 'academic_year', 'meta_value' => (string) $year->id],
            ['meta_key' => 'institute_category', 'meta_value' => 'school'],
            ['meta_key' => 'institute_settings', 'meta_value' => json_encode(['name' => 'Tinishu Metti High School', 'short_name' => 'TMHS'])],
        ]);
        Cache::flush();
    }

    public function testPublicAndStudentAdmissionsPortalFlows(): void
    {
        Storage::fake('local');

        $controller = new PublicAdmissionsController(app(AdmissionsService::class));

        // Closed by default when no dates are scheduled
        $closedView = $controller->index(Request::create('/admissions', 'GET'));
        $closedHtml = $closedView->with([
            'appSettings' => ['institute_settings' => ['name' => 'TMHS']],
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();
        $this->assertStringContainsString('Online admissions are currently closed', $closedHtml);

        $closedSubmit = $controller->storeGrade9(Request::create('/admissions/grade9', 'POST', [
            'name' => 'Blocked Applicant',
        ]));
        $this->assertTrue($closedSubmit->isRedirect());
        $this->assertSame(0, EnrollmentApplication::count());

        // Past window should also be closed
        app(\App\Http\Controllers\Backend\AdmissionsController::class)
            ->toggleOnlineAdmissions(Request::create('/admissions/toggle', 'POST', [
                'start_date' => now()->subDays(10)->toDateString(),
                'end_date' => now()->subDays(2)->toDateString(),
            ]));
        $expiredView = $controller->index(Request::create('/admissions', 'GET'));
        $expiredHtml = $expiredView->with([
            'appSettings' => ['institute_settings' => ['name' => 'TMHS']],
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();
        $this->assertStringContainsString('have ended', $expiredHtml);

        // Registrar / Admin sets an active date window covering today
        app(\App\Http\Controllers\Backend\AdmissionsController::class)
            ->toggleOnlineAdmissions(Request::create('/admissions/toggle', 'POST', [
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDays(7)->toDateString(),
            ]));

        $pageView = $controller->index(Request::create('/admissions', 'GET'));
        $html = $pageView->with([
            'appSettings' => ['institute_settings' => ['name' => 'TMHS']],
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();
        $this->assertStringContainsString('Grade 9 New Admission', $html);
        $this->assertStringContainsString('Transfer Admission', $html);

        $grade9Response = $controller->storeGrade9(Request::create('/admissions/grade9', 'POST', [
            'name' => 'Dawit Kebede',
            'dob' => '2011-05-12',
            'gender' => 'Male',
            'nationality' => 'Ethiopian',
            'permanent_address' => 'Metti Town Kebele 01',
            'ministry_exam_registration_no' => 'ETH-G8-2026-9901',
        ], [], [
            'grade8_certificate' => UploadedFile::fake()->create('grade8.pdf', 120, 'application/pdf'),
        ]));

        $this->assertTrue($grade9Response->isRedirect());
        $this->assertSame(1, EnrollmentApplication::where('entry_type', 'GRADE_9_NEW')->count());

        // Student continuation application flow
        $studentUser = User::create([
            'name' => 'Student User',
            'username' => 'stu_cont_1',
            'password' => bcrypt('Secret123!'),
            'status' => true,
        ]);
        UserRole::create(['user_id' => $studentUser->id, 'role_id' => AppHelper::USER_STUDENT]);

        $grade9 = IClass::create(['name' => 'Grade 9', 'numeric_value' => 9, 'order' => 1, 'status' => AppHelper::ACTIVE]);
        $sectionA = Section::create(['name' => 'A', 'class_id' => $grade9->id, 'status' => AppHelper::ACTIVE]);

        $student = Student::create(['user_id' => $studentUser->id, 'name' => 'Student User', 'status' => AppHelper::ACTIVE]);
        $prevYear = AcademicYear::where('title', '2018 E.C.')->first();
        $prevReg = Registration::create([
            'regi_no' => 'REG-2018-01',
            'student_id' => $student->id,
            'class_id' => $grade9->id,
            'section_id' => $sectionA->id,
            'academic_year_id' => $prevYear->id,
            'roll_no' => 1,
            'status' => AppHelper::ACTIVE,
        ]);
        DB::table('academic_records')->insert([
            'student_id' => $student->id,
            'registration_id' => $prevReg->id,
            'academic_year_id' => $prevYear->id,
            'class_id' => $grade9->id,
            'grade_level' => 9,
            'final_result' => 'PROMOTED',
            'published_at' => now()->subDays(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Auth::login($studentUser);
        $continueResponse = $controller->storeContinuation(Request::create('/admissions/continue', 'POST', [
            'target_grade' => 10,
        ]));
        $this->assertTrue($continueResponse->isRedirect());
        $this->assertSame(1, EnrollmentApplication::where('student_id', $student->id)->where('entry_type', 'CONTINUING')->count());
    }

    public function testFeeDueReminderServiceAndCommandDispatchBilingualTemplate(): void
    {
        NotificationTemplate::create([
            'template_key' => 'fee_due_reminder',
            'name' => 'Fee Due Reminder',
            'channel' => 'both',
            'body_en' => 'Reminder for {student_name}: {invoice_title} owes {balance} by {due_date}.',
            'body_am' => 'ማሳሰቢያ ለ {student_name}: {balance}',
            'is_active' => true,
        ]);

        $studentUser = User::create([
            'name' => 'Abel Tadesse',
            'username' => 'abel_stu',
            'password' => bcrypt('Secret123!'),
            'status' => true,
        ]);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'name' => 'Abel Tadesse',
            'status' => AppHelper::ACTIVE,
        ]);

        $year = AcademicYear::where('title', '2019 E.C.')->first();
        $class = IClass::create(['name' => 'Grade 10', 'numeric_value' => 10, 'order' => 2, 'status' => AppHelper::ACTIVE]);
        $section = Section::create(['name' => 'A', 'class_id' => $class->id, 'status' => AppHelper::ACTIVE]);
        $reg = Registration::create([
            'regi_no' => 'REG-100',
            'student_id' => $student->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'academic_year_id' => $year->id,
            'roll_no' => 1,
            'status' => AppHelper::ACTIVE,
        ]);

        StudentFeeInvoice::create([
            'invoice_no' => 'INV-2026-001',
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'registration_id' => $reg->id,
            'student_id' => $student->id,
            'title' => 'Semester 1 Tuition',
            'gross_amount' => 1500,
            'discount_amount' => 0,
            'net_amount' => 1500,
            'paid_amount' => 500,
            'due_date' => now()->subDay()->toDateString(),
            'status' => 'PARTIAL',
        ]);

        $exitCode = Artisan::call('fees:send-reminders');
        $this->assertSame(0, $exitCode);

        $notification = DB::table('notifications')->where('notifiable_id', $studentUser->id)->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('Abel Tadesse', $notification->data);
        $this->assertStringContainsString('ETB 1,000.00', $notification->data);
    }

    public function testSectionMasterRosterRankingAndBulkReportCards(): void
    {
        $year = AcademicYear::where('title', '2019 E.C.')->first();
        $class = IClass::create(['name' => 'Grade 11', 'numeric_value' => 11, 'order' => 3, 'status' => AppHelper::ACTIVE]);
        $section = Section::create(['name' => 'A', 'class_id' => $class->id, 'status' => AppHelper::ACTIVE]);
        $exam = Exam::create(['name' => 'Semester 1 Final', 'class_id' => $class->id, 'status' => AppHelper::ACTIVE]);
        $math = Subject::create(['name' => 'Mathematics', 'class_id' => $class->id, 'status' => AppHelper::ACTIVE]);
        $phys = Subject::create(['name' => 'Physics', 'class_id' => $class->id, 'status' => AppHelper::ACTIVE]);

        $s1 = Student::create(['name' => 'Hana Tesfaye', 'status' => AppHelper::ACTIVE]);
        $s2 = Student::create(['name' => 'Bikila Gemechu', 'status' => AppHelper::ACTIVE]);
        $r1 = Registration::create(['regi_no' => 'G11-001', 'student_id' => $s1->id, 'class_id' => $class->id, 'section_id' => $section->id, 'academic_year_id' => $year->id, 'roll_no' => 1, 'status' => AppHelper::ACTIVE]);
        $r2 = Registration::create(['regi_no' => 'G11-002', 'student_id' => $s2->id, 'class_id' => $class->id, 'section_id' => $section->id, 'academic_year_id' => $year->id, 'roll_no' => 2, 'status' => AppHelper::ACTIVE]);

        Mark::create(['academic_year_id' => $year->id, 'class_id' => $class->id, 'section_id' => $section->id, 'registration_id' => $r1->id, 'exam_id' => $exam->id, 'subject_id' => $math->id, 'total_marks' => 95, 'grade' => 'A', 'point' => 4.0, 'present' => '1']);
        Mark::create(['academic_year_id' => $year->id, 'class_id' => $class->id, 'section_id' => $section->id, 'registration_id' => $r1->id, 'exam_id' => $exam->id, 'subject_id' => $phys->id, 'total_marks' => 90, 'grade' => 'A', 'point' => 4.0, 'present' => '1']);
        Result::create(['academic_year_id' => $year->id, 'class_id' => $class->id, 'registration_id' => $r1->id, 'exam_id' => $exam->id, 'total_marks' => 185, 'grade' => 'A', 'point' => 4.0, 'subject_fail_count' => 0]);

        Mark::create(['academic_year_id' => $year->id, 'class_id' => $class->id, 'section_id' => $section->id, 'registration_id' => $r2->id, 'exam_id' => $exam->id, 'subject_id' => $math->id, 'total_marks' => 70, 'grade' => 'B', 'point' => 3.0, 'present' => '1']);
        Mark::create(['academic_year_id' => $year->id, 'class_id' => $class->id, 'section_id' => $section->id, 'registration_id' => $r2->id, 'exam_id' => $exam->id, 'subject_id' => $phys->id, 'total_marks' => 80, 'grade' => 'B+', 'point' => 3.5, 'present' => '1']);
        Result::create(['academic_year_id' => $year->id, 'class_id' => $class->id, 'registration_id' => $r2->id, 'exam_id' => $exam->id, 'total_marks' => 150, 'grade' => 'B', 'point' => 3.25, 'subject_fail_count' => 0]);

        $controller = new MarkController();
        $rosterView = $controller->masterRoster(Request::create('/result/roster', 'GET', [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'exam_id' => $exam->id,
        ]));
        $rosterData = $rosterView->getData()['roster'];
        $this->assertSame('Hana Tesfaye', $rosterData['rows'][0]['student_name']);
        $this->assertSame('1st', $rosterData['rows'][0]['ordinal_rank']);
        $this->assertSame('2nd', $rosterData['rows'][1]['ordinal_rank']);

        $cardsView = $controller->bulkReportCards(Request::create('/result/report-cards', 'GET', [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'exam_id' => $exam->id,
        ]));
        $cardsHtml = $cardsView->with(['appSettings' => ['institute_settings' => ['name' => 'Tinishu Metti High School']]])->render();
        $this->assertStringContainsString('Hana Tesfaye', $cardsHtml);
        $this->assertStringContainsString('1st / 2', $cardsHtml);
    }

    public function testStaffIdCardsAndAdminDashboardInsights(): void
    {
        $emp = Employee::create([
            'role_id' => AppHelper::USER_TEACHER,
            'id_card' => 'TMHS-T-007',
            'name' => 'Abebe Bekele',
            'qualification' => 'MSc Physics',
            'status' => AppHelper::ACTIVE,
        ]);

        $docController = new DocumentController();
        $listView = $docController->employeeIdCards(Request::create('/documents/staff-id-cards', 'GET'));
        $this->assertCount(1, $listView->getData()['employees']);

        $printView = $docController->employeeIdCardsPrint(Request::create('/documents/staff-id-cards/print', 'GET', [
            'employee_ids' => [$emp->id],
        ]));
        $printHtml = $printView->with(['appSettings' => ['institute_settings' => ['name' => 'Tinishu Metti High School']]])->render();
        $this->assertStringContainsString('Abebe Bekele', $printHtml);
        $this->assertStringContainsString('TMHS-T-007', $printHtml);
        $this->assertStringContainsString('<svg', $printHtml);

        // Verify dashboard insights for Admin
        AcademicCalendarEvent::create([
            'title' => 'Ethiopian Epiphany',
            'title_am' => 'ጥምቀት',
            'category' => 'PUBLIC_HOLIDAY',
            'event_date' => now()->addDays(5)->toDateString(),
            'is_holiday' => true,
            'status' => AppHelper::ACTIVE,
        ]);

        $admin = User::create([
            'name' => 'Admin User',
            'username' => 'admin_dash',
            'password' => bcrypt('Secret123!'),
            'status' => true,
        ]);
        Auth::login($admin);
        session(['user_role_id' => AppHelper::USER_ADMIN]);

        $userController = app(UserController::class);
        $dashView = $userController->dashboard(Request::create('/dashboard', 'GET'));
        $insights = $dashView->getData()['adminInsights'];
        $this->assertNotNull($insights);
        $this->assertCount(1, $insights['upcomingEvents']);

        // Verify Role permission checkboxes include Action/Special permissions (e.g. Collect, Approve, Admissions)
        DB::table('permissions')->insert([
            ['slug' => 'fees.payment_collect', 'name' => 'Fee Payment Collect', 'group' => 'Fees & Accounting'],
            ['slug' => 'payroll.run_approve', 'name' => 'Payroll Run Approve', 'group' => 'Payroll'],
            ['slug' => 'admissions.toggle', 'name' => 'Open or Close Online Admissions', 'group' => 'Admissions'],
        ]);
        $roleView = $userController->roleUpdate(Request::create('/role/update/' . AppHelper::USER_TEACHER, 'GET'), AppHelper::USER_TEACHER);
        $permList = $roleView->getData()['permissionList'];
        $this->assertSame('Fee Payment Collect', $permList['Fees & Accounting']['Fee Payment Collect']['Actions']['Allow']['full_name']);
        $this->assertSame('Payroll Run Approve', $permList['Payroll']['Payroll Run Approve']['Actions']['Allow']['full_name']);
        $this->assertSame('Open or Close Online Admissions', $permList['Admissions']['Open or Close Online Admissions']['Actions']['Allow']['full_name']);

        // Superadmin updating Admin role should preserve Administration permissions
        $adminUser = User::create([
            'name' => 'Super Admin',
            'username' => 'super_role_test',
            'password' => bcrypt('Secret123!'),
            'status' => true,
        ]);
        $adminUser->is_super_admin = true;
        $adminUser->save();
        Auth::login($adminUser);
        $adminPermId = DB::table('permissions')->insertGetId([
            'slug' => 'user.index',
            'name' => 'User View',
            'group' => 'Administration',
        ]);
        $updateRes = $userController->roleUpdate(Request::create('/role/update/' . AppHelper::USER_ADMIN, 'POST', [
            'permissions' => [(string) $adminPermId],
        ]), AppHelper::USER_ADMIN);
        $this->assertTrue($updateRes->isRedirect());
        $this->assertNull(session('error'), (string) session('error'));
        $this->assertTrue(DB::table('roles_permissions')
            ->where('role_id', AppHelper::USER_ADMIN)
            ->where('permission_id', $adminPermId)
            ->whereNull('deleted_at')
            ->exists());

        // Verify unexpected system failures are recorded into system_audit_logs with full diagnostics
        $handler = app(\App\Exceptions\Handler::class);
        $handler->report(new \RuntimeException('Database connection lost unexpectedly'));
        $failureLog = \App\SystemAuditLog::where('action', 'system.exception')->latest('id')->first();
        $this->assertNotNull($failureLog);
        $this->assertSame('RuntimeException', $failureLog->metadata['exception']);
        $this->assertSame('Database connection lost unexpectedly', $failureLog->metadata['message']);
        $this->assertArrayHasKey('file', $failureLog->metadata);
        $this->assertArrayHasKey('line', $failureLog->metadata);
        $this->assertArrayHasKey('trace', $failureLog->metadata);

        // Verify SystemLogController filters by errors category
        $auditView = app(\App\Http\Controllers\Backend\SystemLogController::class)
            ->index(Request::create('/system-log/audit', 'GET', ['category' => 'errors']));
        $this->assertGreaterThanOrEqual(1, $auditView->getData()['logs']->total());

        // Verify signed email verification link works even when clicked without an active session
        Auth::logout();
        $unverifiedUser = User::create([
            'name' => 'Parent Verify Test',
            'username' => 'parent_verify_test',
            'email' => 'parent_verify@example.com',
            'password' => bcrypt('Secret123!'),
            'status' => true,
        ]);
        $signedVerifyUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $unverifiedUser->id, 'hash' => sha1($unverifiedUser->email)]
        );
        $this->get($signedVerifyUrl)->assertRedirect(route('login'));
        $this->assertTrue($unverifiedUser->fresh()->hasVerifiedEmail());

        // Verify Student Exam & Grade views hide admin Add/Edit/Delete/Status controls
        $studentViewer = User::create([
            'name' => 'Student Viewer',
            'username' => 'stu_exam_view',
            'password' => bcrypt('Secret123!'),
            'status' => true,
        ]);
        Auth::login($studentViewer);
        session(['user_role_id' => AppHelper::USER_STUDENT]);

        $examViewHtml = app(\App\Http\Controllers\Backend\ExamController::class)
            ->index(Request::create('/exam', 'GET'))
            ->with(['appSettings' => ['institute_settings' => ['name' => 'TMHS']], 'errors' => new \Illuminate\Support\ViewErrorBag(), 'frontend_website' => 0, 'show_language' => 0, 'locale' => 'en', 'languages' => [], 'institute_category' => 'school'])
            ->render();
        $this->assertStringNotContainsString('Add New', $examViewHtml);
        $this->assertStringNotContainsString('Open For Marks Entry', $examViewHtml);

        $gradeViewHtml = app(\App\Http\Controllers\Backend\ExamController::class)
            ->gradeIndex(Request::create('/grade', 'GET'))
            ->with(['appSettings' => ['institute_settings' => ['name' => 'TMHS']], 'errors' => new \Illuminate\Support\ViewErrorBag(), 'frontend_website' => 0, 'show_language' => 0, 'locale' => 'en', 'languages' => [], 'institute_category' => 'school'])
            ->render();
        $this->assertStringNotContainsString('Add New', $gradeViewHtml);
        $this->assertStringNotContainsString('<th class="notexport"', $gradeViewHtml);

        // Verify Student role does not have staff attendance/marks management permissions after seeding
        (new \RolesTableSeeder())->run();
        (new \PermissionTableSeeder())->run();
        foreach (['student_attendance.edit', 'student_attendance.update', 'student_attendance.index', 'marks.index'] as $staffSlug) {
            $permId = DB::table('permissions')->where('slug', $staffSlug)->value('id');
            $this->assertFalse(
                DB::table('roles_permissions')
                    ->where('role_id', AppHelper::USER_STUDENT)
                    ->where('permission_id', $permId)
                    ->whereNull('deleted_at')
                    ->exists(),
                "Student role should not have {$staffSlug}"
            );
        }

        // Verify Teacher role does not have admin Exam/Grade edit or Website Teacher Profile permissions
        foreach (['exam.create', 'exam.grade.edit', 'teacher_profile.create', 'site.gallery_image'] as $revokedTeacherSlug) {
            $permId = DB::table('permissions')->where('slug', $revokedTeacherSlug)->value('id');
            $this->assertFalse(
                DB::table('roles_permissions')
                    ->where('role_id', AppHelper::USER_TEACHER)
                    ->where('permission_id', $permId)
                    ->whereNull('deleted_at')
                    ->exists(),
                "Teacher role should not have {$revokedTeacherSlug}"
            );
        }
    }

    public function testLibrarianDashboardHidesStudentAttendanceChartAndShowsLibrarySummary(): void
    {
        (new \RolesTableSeeder())->run();
        (new \PermissionTableSeeder())->run();

        $librarian = User::create([
            'name' => 'Test Librarian',
            'username' => 'librarian_dash_test',
            'password' => bcrypt('Secret123!'),
            'status' => true,
        ]);
        \App\UserRole::create([
            'user_id' => $librarian->id,
            'role_id' => AppHelper::USER_LIBRARIAN,
        ]);

        Auth::login($librarian);
        session(['user_role_id' => AppHelper::USER_LIBRARIAN]);

        $dashView = app(UserController::class)->dashboard(Request::create('/dashboard', 'GET'));
        $dashHtml = $dashView->with([
            'appSettings' => ['institute_settings' => ['name' => 'TMHS']],
            'errors' => new \Illuminate\Support\ViewErrorBag(),
            'frontend_website' => 0,
            'show_language' => 0,
            'locale' => 'en',
            'languages' => [],
            'institute_category' => 'school',
        ])->render();

        $this->assertStringNotContainsString('id="attendanceChart"', $dashHtml);
        $this->assertStringNotContainsString("Students' Attendance Today", $dashHtml);
        $this->assertStringContainsString('Total Books in Catalog', $dashHtml);
        $this->assertStringContainsString('Books Catalog', $dashHtml);
        $this->assertStringContainsString('Issue &amp; Return', $dashHtml);
    }

    public function testReceptionistRoleRevokesAcademicStructureAndShowsOverviewDashboard(): void
    {
        (new \RolesTableSeeder())->run();
        (new \PermissionTableSeeder())->run();

        foreach (['academic.class', 'academic.section', 'academic.subject'] as $revokedSlug) {
            $permId = DB::table('permissions')->where('slug', $revokedSlug)->value('id');
            $this->assertFalse(
                DB::table('roles_permissions')
                    ->where('role_id', AppHelper::USER_RECEPTIONIST)
                    ->where('permission_id', $permId)
                    ->whereNull('deleted_at')
                    ->exists(),
                "Receptionist role should not have {$revokedSlug}"
            );
        }

        $receptionist = User::create([
            'name' => 'Test Receptionist',
            'username' => 'receptionist_dash_test',
            'password' => bcrypt('Secret123!'),
            'status' => true,
        ]);
        \App\UserRole::create([
            'user_id' => $receptionist->id,
            'role_id' => AppHelper::USER_RECEPTIONIST,
        ]);

        Auth::login($receptionist);
        session(['user_role_id' => AppHelper::USER_RECEPTIONIST]);

        $dashView = app(UserController::class)->dashboard(Request::create('/dashboard', 'GET'));
        $dashHtml = $dashView->with([
            'appSettings' => ['institute_settings' => ['name' => 'TMHS']],
            'errors' => new \Illuminate\Support\ViewErrorBag(),
            'frontend_website' => 0,
            'show_language' => 0,
            'locale' => 'en',
            'languages' => [],
            'institute_category' => 'school',
        ])->render();

        $this->assertStringNotContainsString('id="attendanceChart"', $dashHtml);
        $this->assertStringContainsString('Active Students', $dashHtml);
        $this->assertStringContainsString('Active Teachers', $dashHtml);
        $this->assertStringContainsString('Student Directory', $dashHtml);
        $this->assertStringContainsString('Teacher Directory', $dashHtml);
    }

    public function testRegistrarDashboardShowsAdmissionsAndDocumentsOverview(): void
    {
        (new \RolesTableSeeder())->run();
        (new \PermissionTableSeeder())->run();

        $registrarRoleId = DB::table('roles')->whereRaw('LOWER(name) = ?', ['registrar'])->value('id');
        foreach (['student.show', 'admissions.review_index', 'documents.transcript', 'documents.clearances', 'documents.id_cards'] as $slug) {
            $permId = DB::table('permissions')->where('slug', $slug)->value('id');
            $this->assertTrue(
                DB::table('roles_permissions')
                    ->where('role_id', $registrarRoleId)
                    ->where('permission_id', $permId)
                    ->whereNull('deleted_at')
                    ->exists(),
                "Registrar role should have {$slug} permission"
            );
        }

        $registrar = User::create([
            'name' => 'Test Registrar',
            'username' => 'registrar_dash_test',
            'password' => bcrypt('Secret123!'),
            'status' => true,
        ]);
        \App\UserRole::create([
            'user_id' => $registrar->id,
            'role_id' => $registrarRoleId,
        ]);

        Auth::login($registrar);
        session(['user_role_id' => AppHelper::USER_REGISTRAR]);

        $dashView = app(UserController::class)->dashboard(Request::create('/dashboard', 'GET'));
        $dashHtml = $dashView->with([
            'appSettings' => ['institute_settings' => ['name' => 'TMHS']],
            'errors' => new \Illuminate\Support\ViewErrorBag(),
            'frontend_website' => 0,
            'show_language' => 0,
            'locale' => 'en',
            'languages' => [],
            'institute_category' => 'school',
        ])->render();

        $this->assertStringNotContainsString('id="attendanceChart"', $dashHtml);
        $this->assertStringContainsString('Pending Admissions', $dashHtml);
        $this->assertStringContainsString('Active Students', $dashHtml);
        $this->assertStringContainsString('Issued Clearances', $dashHtml);
        $this->assertStringContainsString('Clearance Certificates', $dashHtml);
        $this->assertStringContainsString('Review Applications', $dashHtml);
        $this->assertStringContainsString('Student Records', $dashHtml);
    }

    public function testAccountantTeacherDashboardsAndFlexibleDateMutators(): void
    {
        // Flexible date/time mutators prevent Carbon::createFromFormat crashes during real data entry
        $emp = new Employee();
        $emp->joining_date = '2026-09-10';
        $emp->leave_date = '15/10/2026';
        $emp->duty_start = '08:30:00';
        $emp->duty_end = '04:30 pm';
        $this->assertSame('2026-09-10', $emp->getAttributes()['joining_date']);
        $this->assertSame('2026-10-15', $emp->getAttributes()['leave_date']);
        $this->assertSame('08:30:00', $emp->getAttributes()['duty_start']);
        $this->assertSame('16:30:00', $emp->getAttributes()['duty_end']);

        $empAtt = new \App\EmployeeAttendance();
        $empAtt->attendance_date = '2026-12-25';
        $this->assertSame('2026-12-25', $empAtt->getAttributes()['attendance_date']);

        $stuAtt = new \App\StudentAttendance();
        $stuAtt->attendance_date = '25/12/2026';
        $this->assertSame('2026-12-25', $stuAtt->getAttributes()['attendance_date']);

        $leave = new \App\Leave();
        $leave->leave_date = '2026-12-26';
        $this->assertSame('2026-12-26', $leave->getAttributes()['leave_date']);

        // Accountant dashboard shows financial overview and hides attendance chart
        $accountant = User::create([
            'name' => 'Test Accountant',
            'username' => 'acct_dash_test',
            'password' => bcrypt('Secret123!'),
            'status' => true,
        ]);
        \App\UserRole::create([
            'user_id' => $accountant->id,
            'role_id' => AppHelper::USER_ACCOUNTANT,
        ]);
        Auth::login($accountant);
        session(['user_role_id' => AppHelper::USER_ACCOUNTANT]);
        $acctHtml = app(UserController::class)->dashboard(Request::create('/dashboard', 'GET'))->with([
            'appSettings' => ['institute_settings' => ['name' => 'TMHS']],
            'errors' => new \Illuminate\Support\ViewErrorBag(),
            'frontend_website' => 0,
            'show_language' => 0,
            'locale' => 'en',
            'languages' => [],
            'institute_category' => 'school',
        ])->render();
        $this->assertStringNotContainsString('id="attendanceChart"', $acctHtml);
        $this->assertStringContainsString('Fees Collected', $acctHtml);
        $this->assertStringContainsString('Outstanding Balance', $acctHtml);
        $this->assertStringContainsString('Unpaid / Partial Invoices', $acctHtml);
        $this->assertStringContainsString('Draft Payroll Runs', $acctHtml);

        // Teacher dashboard shows Quick Links section
        $teacher = User::create([
            'name' => 'Test Teacher',
            'username' => 'teacher_dash_test',
            'password' => bcrypt('Secret123!'),
            'status' => true,
        ]);
        \App\UserRole::create([
            'user_id' => $teacher->id,
            'role_id' => AppHelper::USER_TEACHER,
        ]);
        Auth::login($teacher);
        session(['user_role_id' => AppHelper::USER_TEACHER]);
        $teacherHtml = app(UserController::class)->dashboard(Request::create('/dashboard', 'GET'))->with([
            'appSettings' => ['institute_settings' => ['name' => 'TMHS']],
            'errors' => new \Illuminate\Support\ViewErrorBag(),
            'frontend_website' => 0,
            'show_language' => 0,
            'locale' => 'en',
            'languages' => [],
            'institute_category' => 'school',
        ])->render();
        $this->assertStringContainsString('Quick Links', $teacherHtml);
        $this->assertStringContainsString('Notice Board', $teacherHtml);
    }

    public function testLocalSiteVisitorAnalyticsReplacesGoogleAnalyticsDashboard(): void
    {
        $this->assertSame('Chrome', \App\SiteVisit::detectBrowser('Mozilla/5.0 Chrome/120.0.0.0 Safari/537.36'));
        $this->assertSame('Edge', \App\SiteVisit::detectBrowser('Mozilla/5.0 Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0'));
        $this->assertSame('Firefox', \App\SiteVisit::detectBrowser('Mozilla/5.0 Firefox/121.0'));
        $this->assertSame('Mobile', \App\SiteVisit::detectDeviceType('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile'));
        $this->assertTrue(\App\SiteVisit::isBot('Googlebot/2.1'));

        if (!Schema::hasTable('site_visits')) {
            Schema::create('site_visits', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->bigIncrements('id');
                $table->date('visited_date');
                $table->string('path', 255);
                $table->string('visitor_hash', 64);
                $table->string('browser', 50);
                $table->string('device_type', 20);
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();
            });
        }

        \App\SiteVisit::create([
            'visited_date' => now()->toDateString(),
            'path' => '/',
            'visitor_hash' => hash('sha256', 'visitor-1'),
            'browser' => 'Chrome',
            'device_type' => 'Desktop',
        ]);

        $admin = User::create([
            'name' => 'Site Admin',
            'username' => 'site_admin_test',
            'password' => bcrypt('Secret123!'),
            'status' => true,
        ]);
        $admin->is_super_admin = true;
        $admin->save();
        Auth::login($admin);

        $html = app(\App\Http\Controllers\Backend\SiteController::class)->dashboard()->with([
            'appSettings' => ['institute_settings' => ['name' => 'TMHS']],
            'errors' => new \Illuminate\Support\ViewErrorBag(),
            'frontend_website' => 1,
            'show_language' => 0,
            'locale' => 'en',
            'languages' => [],
            'institute_category' => 'school',
        ])->render();

        $this->assertStringContainsString('Website Analytics Report', $html);
        $this->assertStringContainsString('This Week vs Last Week', $html);
        $this->assertStringContainsString('This Year vs Last Year', $html);
        $this->assertStringContainsString('Top Browsers', $html);
        $this->assertStringContainsString('Chrome', $html);
        $this->assertStringContainsString('Active Users: 1', $html);
        $this->assertStringNotContainsString('gapi.load', $html);
    }
}
