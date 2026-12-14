<?php

namespace Tests\Feature;

use App\Assignment;
use App\AssignmentSubmission;
use App\Book;
use App\BookStock;
use App\Http\Controllers\Backend\AnnouncementController;
use App\Http\Controllers\Backend\AssignmentController;
use App\Http\Controllers\Backend\FeeController;
use App\Http\Controllers\Backend\LibraryController;
use App\Http\Helpers\AppHelper;
use App\Notifications\UserActivity;
use App\Services\AdmissionsService;
use App\Services\AuditLogger;
use App\Services\RealtimeNotificationService;
use App\Services\SmsNotificationService;
use App\StudentFeeInvoice;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RealtimeWorkflowNotificationsTest extends TestCase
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

        $schema->create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->string('password');
            $table->boolean('status')->default(true);
            $table->boolean('is_super_admin')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('user_roles', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('role_id');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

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

        $schema->create('academic_years', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title');
            $table->date('start_date');
            $table->date('end_date');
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
            $table->unsignedInteger('class_id');
            $table->string('status', 1)->default('1');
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
            $table->string('phone_no')->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('students', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('name');
            $table->unsignedTinyInteger('gender')->default(1);
            $table->string('student_code')->nullable();
            $table->string('nationality', 50)->default('Ethiopian');
            $table->string('phone_no')->nullable();
            $table->string('father_phone_no')->nullable();
            $table->string('mother_phone_no')->nullable();
            $table->string('guardian_phone_no')->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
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

        $schema->create('sms_gateway_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->string('account_sid')->nullable();
            $table->text('auth_token')->nullable();
            $table->string('from_number')->nullable();
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });

        $schema->create('enrollment_applications', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('student_id')->nullable();
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('previous_academic_year_id')->nullable();
            $table->unsignedInteger('previous_registration_id')->nullable();
            $table->unsignedInteger('target_grade');
            $table->string('entry_type', 30);
            $table->string('status', 40);
            $table->string('name');
            $table->date('dob');
            $table->string('gender', 5);
            $table->string('nationality', 50);
            $table->string('email')->nullable();
            $table->string('phone_no')->nullable();
            $table->string('permanent_address');
            $table->string('ministry_exam_registration_no')->nullable();
            $table->string('grade8_certificate_path')->nullable();
            $table->string('previous_school')->nullable();
            $table->date('certificate_issue_date')->nullable();
            $table->string('transfer_document_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $migrations = [
            '2026_12_13_100000_create_fee_management_tables.php' => \CreateFeeManagementTables::class,
            '2026_12_13_110000_create_timetable_and_lms_tables.php' => \CreateTimetableAndLmsTables::class,
            '2026_12_13_120000_create_library_and_payroll_tables.php' => \CreateLibraryAndPayrollTables::class,
            '2026_12_13_130000_create_parent_portal_and_announcements_tables.php' => \CreateParentPortalAndAnnouncementsTables::class,
        ];
        foreach ($migrations as $file => $class) {
            require_once database_path('migrations/'.$file);
            (new $class())->up();
        }

        DB::table('roles')->insert([
            ['id' => AppHelper::USER_ADMIN, 'name' => 'Admin'],
            ['id' => AppHelper::USER_TEACHER, 'name' => 'Teacher'],
            ['id' => AppHelper::USER_STUDENT, 'name' => 'Student'],
            ['id' => AppHelper::USER_PARENTS, 'name' => 'Parents'],
        ]);

        DB::table('users')->insert([
            ['id' => 1, 'name' => 'School Admin', 'username' => 'admin1', 'password' => bcrypt('secret'), 'status' => true],
            ['id' => 2, 'name' => 'Student User', 'username' => 'student1', 'password' => bcrypt('secret'), 'status' => true],
            ['id' => 3, 'name' => 'Parent User', 'username' => 'parent1', 'password' => bcrypt('secret'), 'status' => true],
            ['id' => 4, 'name' => 'Inactive Parent', 'username' => 'parent_off', 'password' => bcrypt('secret'), 'status' => false],
        ]);
        DB::table('user_roles')->insert([
            ['user_id' => 1, 'role_id' => AppHelper::USER_ADMIN],
            ['user_id' => 2, 'role_id' => AppHelper::USER_STUDENT],
            ['user_id' => 3, 'role_id' => AppHelper::USER_PARENTS],
            ['user_id' => 4, 'role_id' => AppHelper::USER_PARENTS],
        ]);

        DB::table('academic_years')->insert([
            'id' => 1,
            'title' => '2019 E.C.',
            'start_date' => '2026-09-11',
            'end_date' => '2027-07-07',
            'status' => '1',
        ]);
        DB::table('app_metas')->insert([
            'meta_key' => 'academic_year',
            'meta_value' => '1',
        ]);
        DB::table('i_classes')->insert([
            'id' => 1,
            'name' => 'Grade 9',
            'numeric_value' => 9,
            'order' => 9,
            'status' => '1',
        ]);
        DB::table('sections')->insert([
            'id' => 1,
            'name' => 'A',
            'class_id' => 1,
            'status' => '1',
        ]);
        DB::table('subjects')->insert([
            'id' => 1,
            'name' => 'Physics',
            'class_id' => 1,
            'status' => '1',
        ]);
        DB::table('students')->insert([
            'id' => 1,
            'user_id' => 2,
            'name' => 'Selamawit Tadesse',
            'student_code' => 'TMHS-001',
            'nationality' => 'Ethiopian',
            'status' => '1',
        ]);
        DB::table('parent_student')->insert([
            ['parent_user_id' => 3, 'student_id' => 1, 'relationship' => 'Mother', 'is_primary' => true],
            ['parent_user_id' => 4, 'student_id' => 1, 'relationship' => 'Father', 'is_primary' => false],
        ]);
        DB::table('registrations')->insert([
            'id' => 1,
            'regi_no' => '2691001',
            'student_id' => 1,
            'class_id' => 1,
            'section_id' => 1,
            'academic_year_id' => 1,
            'roll_no' => 1,
            'status' => '1',
        ]);

        Auth::login(User::find(1));
        session(['user_role_id' => AppHelper::USER_ADMIN]);
        Cache::flush();
    }

    public function test_realtime_service_notifies_active_student_and_parents_only()
    {
        Notification::fake();

        $count = app(RealtimeNotificationService::class)->notifyStudentAndParents(
            1,
            'warning',
            'Attendance Alert: Selamawit Tadesse was marked absent.'
        );

        $this->assertSame(2, $count);
        Notification::assertSentTo(User::find(2), UserActivity::class);
        Notification::assertSentTo(User::find(3), UserActivity::class);
        Notification::assertNotSentTo(User::find(4), UserActivity::class);
    }

    public function test_fee_invoice_and_payment_dispatch_realtime_notifications()
    {
        Notification::fake();

        $controller = app(FeeController::class);
        $audit = app(AuditLogger::class);
        $sms = app(SmsNotificationService::class);

        DB::table('fee_categories')->insert(['id' => 1, 'name' => 'Tuition', 'is_mandatory' => true, 'status' => '1']);
        DB::table('fee_structures')->insert([
            'id' => 1,
            'academic_year_id' => 1,
            'class_id' => 1,
            'fee_category_id' => 1,
            'amount' => 1500.00,
            'frequency' => 'SEMESTER',
            'status' => '1',
        ]);

        $controller->generateBulk(Request::create('/fees/invoices/bulk', 'POST', [
            'fee_structure_id' => 1,
            'title' => 'Semester 1 Fee',
        ]), $audit);

        $invoice = StudentFeeInvoice::firstOrFail();
        $controller->collectPayment(Request::create("/fees/invoices/{$invoice->id}/pay", 'POST', [
            'amount' => 500,
            'payment_method' => 'TELEBIRR',
            'paid_at' => '2026-12-14',
        ]), $invoice->id, $audit, $sms);

        Notification::assertSentToTimes(User::find(2), UserActivity::class, 2);
        Notification::assertSentToTimes(User::find(3), UserActivity::class, 2);
    }

    public function test_assignments_and_announcements_dispatch_realtime_notifications()
    {
        Notification::fake();

        $assignmentCtrl = app(AssignmentController::class);
        $audit = app(AuditLogger::class);

        $assignmentCtrl->store(Request::create('/assignments', 'POST', [
            'academic_year_id' => 1,
            'class_id' => 1,
            'section_id' => 1,
            'subject_id' => 1,
            'title' => 'Kinematics Worksheet',
            'description' => 'Complete problems 1-10.',
            'due_date' => '2026-12-20',
            'max_marks' => 20,
        ]), $audit);

        $assignment = Assignment::firstOrFail();
        $submission = AssignmentSubmission::create([
            'assignment_id' => $assignment->id,
            'registration_id' => 1,
            'student_id' => 1,
            'notes' => 'Done',
            'submitted_at' => now(),
        ]);

        $assignmentCtrl->gradeSubmission(Request::create("/assignments/submissions/{$submission->id}/grade", 'POST', [
            'marks_obtained' => 19,
            'feedback' => 'Great work',
        ]), $submission->id, $audit);

        $announcementCtrl = app(AnnouncementController::class);
        $announcementCtrl->store(Request::create('/announcements', 'POST', [
            'title' => 'Parent Teacher Meeting',
            'body' => 'Friday at 9:00 AM.',
            'audience' => 'CLASS',
            'class_id' => 1,
        ]), $audit, app(SmsNotificationService::class));

        Notification::assertSentToTimes(User::find(2), UserActivity::class, 3);
        Notification::assertSentToTimes(User::find(3), UserActivity::class, 3);
        Notification::assertNotSentTo(User::find(1), UserActivity::class);
    }

    public function test_library_and_admissions_dispatch_realtime_notifications()
    {
        Notification::fake();

        $book = Book::create(['isbn' => '978-1', 'title' => 'Grade 9 Physics', 'author' => 'MOE', 'status' => '1']);
        BookStock::create(['book_id' => $book->id, 'quantity' => 5]);

        $libraryCtrl = app(LibraryController::class);
        $audit = app(AuditLogger::class);

        $libraryCtrl->issueBook(Request::create('/library/issues', 'POST', [
            'book_id' => $book->id,
            'borrower_type' => 'STUDENT',
            'student_id' => 1,
            'quantity' => 1,
            'issue_date' => '2026-12-14',
            'due_date' => '2026-12-21',
        ]), $audit);

        app(AdmissionsService::class)->submitGrade9([
            'name' => 'Dawit Mekonnen',
            'dob' => '2011-05-10',
            'gender' => '1',
            'nationality' => 'Ethiopian',
            'permanent_address' => 'Tinishu Metti',
            'ministry_exam_registration_no' => 'ETH-G8-9991',
        ]);

        Notification::assertSentTo(User::find(2), UserActivity::class);
        Notification::assertSentTo(User::find(3), UserActivity::class);
        Notification::assertSentTo(User::find(1), UserActivity::class);
    }
}
