<?php

namespace Tests\Feature;

use App\Book;
use App\BookStock;
use App\Http\Controllers\Backend\DocumentController;
use App\Http\Controllers\Backend\FeeController;
use App\Http\Controllers\Backend\LibraryController;
use App\Http\Controllers\Backend\ParentPortalController;
use App\Http\Controllers\Backend\PayrollController;
use App\Http\Controllers\Backend\PublicController;
use App\Http\Controllers\Backend\TimetableController;
use App\Http\Helpers\AppHelper;
use App\Notifications\PayrollPaidNotification;
use App\Notifications\UserActivity;
use App\Services\AuditLogger;
use App\Services\HtmlSanitizer;
use App\Services\SmsNotificationService;
use App\StudentFeeInvoice;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class EthiopianHighSchoolModulesTest extends TestCase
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
        });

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
            $table->string('email')->nullable();
            $table->unsignedTinyInteger('designation')->default(9);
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

        $schema->create('student_attendances', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('registration_id');
            $table->date('attendance_date');
            $table->string('present', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('exams', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->unsignedInteger('class_id');
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('result_publish', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('exam_id');
            $table->date('publish_date')->nullable();
        });

        $schema->create('results', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('registration_id');
            $table->unsignedInteger('exam_id');
            $table->decimal('total_marks', 8, 2)->default(0);
            $table->string('grade', 10)->nullable();
            $table->decimal('point', 4, 2)->default(0);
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

        DB::table('users')->insert([
            'id' => 1,
            'name' => 'Accountant User',
            'username' => 'accountant1',
            'password' => bcrypt('secret'),
            'status' => true,
        ]);
        DB::table('academic_years')->insert([
            'id' => 1,
            'title' => '2018 E.C.',
            'start_date' => '2025-09-11',
            'end_date' => '2026-07-07',
            'status' => '1',
        ]);
        DB::table('i_classes')->insert([
            'id' => 1,
            'name' => 'Grade 9 - General Secondary',
            'numeric_value' => 92,
            'order' => 9,
            'status' => '1',
        ]);
        DB::table('sections')->insert([
            ['id' => 1, 'name' => 'A', 'class_id' => 1, 'status' => '1'],
            ['id' => 2, 'name' => 'B', 'class_id' => 1, 'status' => '1'],
        ]);
        DB::table('subjects')->insert([
            ['id' => 1, 'name' => 'Mathematics', 'class_id' => 1, 'status' => '1'],
            ['id' => 2, 'name' => 'Physics', 'class_id' => 1, 'status' => '1'],
        ]);
        DB::table('employees')->insert([
            'id' => 1,
            'role_id' => AppHelper::USER_TEACHER,
            'name' => 'Abebe Kebede',
            'status' => '1',
        ]);
        DB::table('students')->insert([
            ['id' => 1, 'name' => 'Selamawit Tadesse', 'student_code' => 'TMHS-001', 'nationality' => 'Ethiopian', 'status' => '1'],
            ['id' => 2, 'name' => 'DawitBekele', 'student_code' => 'TMHS-002', 'nationality' => 'Ethiopian', 'status' => '1'],
        ]);
        DB::table('registrations')->insert([
            ['id' => 1, 'regi_no' => '2592001', 'student_id' => 1, 'class_id' => 1, 'section_id' => 1, 'academic_year_id' => 1, 'roll_no' => 1, 'status' => '1'],
            ['id' => 2, 'regi_no' => '2592002', 'student_id' => 2, 'class_id' => 1, 'section_id' => 2, 'academic_year_id' => 1, 'roll_no' => 1, 'status' => '1'],
        ]);

        $user = User::find(1);
        Auth::login($user);
        session(['user_role_id' => AppHelper::USER_ADMIN]);
        Cache::flush();
    }

    public function test_html_sanitizer_strips_xss_while_preserving_safe_content_and_youtube_embeds()
    {
        $dirty = '<p onclick="alert(1)">Welcome <strong>Students</strong></p>'
            .'<script>alert(1)</script>'
            .'<a href="javascript:evil()" target="_blank">Bad</a>'
            .'<iframe src="https://evil.example/embed"></iframe>'
            .'<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>';

        $clean = HtmlSanitizer::clean($dirty);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('evil.example', $clean);
        $this->assertStringContainsString('<p>Welcome <strong>Students</strong></p>', $clean);
        $this->assertStringContainsString('https://www.youtube.com/embed/dQw4w9WgXcQ', $clean);
    }

    public function test_cms_routes_require_verified_and_twofactor_and_public_section_blocks_students()
    {
        $route = Route::getRoutes()->getByName('site.dashboard');
        $this->assertNotNull($route);
        $this->assertContains('verified', $route->gatherMiddleware());
        $this->assertContains('twofactor', $route->gatherMiddleware());

        session(['user_role_id' => AppHelper::USER_STUDENT]);
        try {
            app(PublicController::class)->getSections(Request::create('/public/get-section', 'GET', ['class' => 1]));
            $this->fail('Expected student role to be forbidden from staff section lookup.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_fee_bulk_generation_and_etb_payment_collection_updates_balance()
    {
        $controller = app(FeeController::class);
        $audit = app(AuditLogger::class);
        $sms = app(SmsNotificationService::class);

        DB::table('fee_categories')->insert(['id' => 1, 'name' => 'Tuition Fee', 'is_mandatory' => true, 'status' => '1']);
        DB::table('fee_structures')->insert([
            'id' => 1,
            'academic_year_id' => 1,
            'class_id' => 1,
            'fee_category_id' => 1,
            'amount' => 3000.00,
            'frequency' => 'SEMESTER',
            'status' => '1',
        ]);

        $controller->generateBulk(Request::create('/fees/invoices/bulk', 'POST', [
            'fee_structure_id' => 1,
            'title' => 'Semester 1 Tuition',
            'discount_amount' => 500,
        ]), $audit);

        $this->assertSame(2, StudentFeeInvoice::count());
        $invoice = StudentFeeInvoice::first();
        $this->assertSame(2500.0, (float) $invoice->net_amount);
        $this->assertSame('UNPAID', $invoice->status);

        $controller->collectPayment(Request::create("/fees/invoices/{$invoice->id}/pay", 'POST', [
            'amount' => 1000,
            'payment_method' => 'TELEBIRR',
            'reference_no' => 'TB12345',
            'paid_at' => '2026-12-13',
        ]), $invoice->id, $audit, $sms);

        $fresh = $invoice->fresh();
        $this->assertSame(1000.0, (float) $fresh->paid_amount);
        $this->assertSame('PARTIAL', $fresh->status);
    }

    public function test_timetable_prevents_teacher_double_booking()
    {
        $controller = app(TimetableController::class);
        $audit = app(AuditLogger::class);

        $controller->store(Request::create('/timetable', 'POST', [
            'academic_year_id' => 1,
            'class_id' => 1,
            'section_id' => 1,
            'subject_id' => 1,
            'teacher_id' => 1,
            'day_of_week' => 1,
            'period_number' => 1,
            'start_time' => '08:00',
            'end_time' => '08:45',
        ]), $audit);

        $clashResponse = $controller->store(Request::create('/timetable', 'POST', [
            'academic_year_id' => 1,
            'class_id' => 1,
            'section_id' => 2,
            'subject_id' => 2,
            'teacher_id' => 1,
            'day_of_week' => 1,
            'period_number' => 1,
            'start_time' => '08:00',
            'end_time' => '08:45',
        ]), $audit);

        $this->assertSame(1, DB::table('class_timetables')->count());
        $this->assertStringContainsString('already assigned', (string) session('error'));
        $this->assertTrue($clashResponse->isRedirect());
    }

    public function test_library_issue_and_return_updates_stock_and_calculates_overdue_fine()
    {
        $controller = app(LibraryController::class);
        $audit = app(AuditLogger::class);

        $book = Book::create([
            'title' => 'Grade 11 Physics Textbook',
            'author' => 'Ministry of Education Ethiopia',
            'quantity' => 5,
            'status' => '1',
        ]);
        BookStock::create(['book_id' => $book->id, 'quantity' => 5]);

        $controller->issueBook(Request::create('/library/issues', 'POST', [
            'book_id' => $book->id,
            'borrower_type' => 'STUDENT',
            'student_id' => 1,
            'quantity' => 2,
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-05',
        ]), $audit);

        $this->assertSame(3, (int) BookStock::where('book_id', $book->id)->value('quantity'));
        $issueId = DB::table('book_issues')->value('id');

        $controller->returnBook(Request::create("/library/issues/{$issueId}/return", 'POST', [
            'return_date' => '2026-12-08',
        ]), $issueId, $audit);

        $this->assertSame(5, (int) BookStock::where('book_id', $book->id)->value('quantity'));
        $this->assertSame(15.0, (float) DB::table('book_issues')->where('id', $issueId)->value('fine_amount'));
    }

    public function test_ethiopian_payroll_tax_and_pension_calculation_on_run_generation()
    {
        $this->assertSame(0.0, PayrollController::calculateEthiopianIncomeTax(600));
        $this->assertSame(60.0, PayrollController::calculateEthiopianIncomeTax(1200));
        $this->assertSame(1185.0, PayrollController::calculateEthiopianIncomeTax(7000));

        $controller = app(PayrollController::class);
        $audit = app(AuditLogger::class);

        $controller->storeStructure(Request::create('/payroll/structures', 'POST', [
            'employee_id' => 1,
            'basic_salary' => 7000,
            'housing_allowance' => 0,
            'transport_allowance' => 0,
            'position_allowance' => 0,
            'employee_pension_rate' => 7,
            'employer_pension_rate' => 11,
        ]), $audit);

        $controller->generateRun(Request::create('/payroll/runs', 'POST', [
            'academic_year_id' => 1,
            'payroll_month' => 4,
            'payroll_year' => 2026,
            'title' => 'Tahsas 2018 Payroll',
        ]), $audit);

        $item = DB::table('payroll_items')->first();
        $this->assertSame(490.0, (float) $item->pension_deduction);
        $this->assertSame(1185.0, (float) $item->income_tax);
        $this->assertSame(5325.0, (float) $item->net_pay);
    }

    public function test_approving_payroll_run_notifies_employee_by_email_and_realtime_alert()
    {
        Notification::fake();

        $staffUser = User::create([
            'name' => 'Abebe Kebede',
            'username' => 'abebet',
            'email' => 'abebe.user@school.test',
            'password' => bcrypt('secret'),
            'status' => AppHelper::ACTIVE,
        ]);

        DB::table('employees')->where('id', 1)->update([
            'user_id' => $staffUser->id,
            'email' => 'abebe.staff@school.test',
        ]);

        $controller = app(PayrollController::class);
        $audit = app(AuditLogger::class);

        $controller->storeStructure(Request::create('/payroll/structures', 'POST', [
            'employee_id' => 1,
            'basic_salary' => 7000,
        ]), $audit);

        $controller->generateRun(Request::create('/payroll/runs', 'POST', [
            'academic_year_id' => 1,
            'payroll_month' => 5,
            'payroll_year' => 2026,
            'title' => 'Tir 2018 Payroll',
        ]), $audit);

        $runId = (int) DB::table('payroll_runs')->orderBy('id', 'desc')->value('id');
        $response = $controller->approveRun($runId, $audit);

        $this->assertSame('PAID', DB::table('payroll_runs')->where('id', $runId)->value('status'));
        $this->assertStringContainsString('1 email notification(s) queued.', (string) $response->getSession()->get('success'));

        Notification::assertSentOnDemand(
            PayrollPaidNotification::class,
            function ($notification, $channels, $notifiable) {
                $mail = $notification->toMail($notifiable);

                return ($notifiable->routes['mail'] ?? null) === 'abebe.staff@school.test'
                    && in_array('mail', $channels, true)
                    && str_contains($mail->subject, '5,325.00')
                    && str_contains($mail->subject, 'Tir 2018 Payroll');
            }
        );

        Notification::assertSentTo($staffUser, UserActivity::class);
    }

    public function test_transfer_clearance_checks_unpaid_fees_and_unreturned_books()
    {
        $docController = app(DocumentController::class);
        $audit = app(AuditLogger::class);

        DB::table('student_fee_invoices')->insert([
            'invoice_no' => 'INV-TEST-1',
            'registration_id' => 1,
            'student_id' => 1,
            'academic_year_id' => 1,
            'class_id' => 1,
            'title' => 'Tuition',
            'subtotal' => 1000,
            'discount_amount' => 0,
            'net_amount' => 1000,
            'paid_amount' => 0,
            'status' => 'UNPAID',
        ]);

        $docController->issueClearance(Request::create('/documents/clearances', 'POST', [
            'registration_id' => 1,
            'clearance_type' => 'TRANSFER',
            'issued_date' => '2026-12-13',
        ]), $audit);

        $draft = DB::table('transfer_clearances')->first();
        $this->assertSame('DRAFT', $draft->status);
        $this->assertSame(0, (int) $draft->fee_cleared);

        DB::table('student_fee_invoices')->where('id', 1)->update(['paid_amount' => 1000, 'status' => 'PAID']);
        $docController->issueClearance(Request::create('/documents/clearances', 'POST', [
            'registration_id' => 1,
            'clearance_type' => 'TRANSFER',
            'issued_date' => '2026-12-13',
        ]), $audit);

        $issued = DB::table('transfer_clearances')->orderBy('id', 'desc')->first();
        $this->assertSame('ISSUED', $issued->status);
        $this->assertSame(1, (int) $issued->fee_cleared);
        $this->assertSame(1, (int) $issued->library_cleared);
    }

    public function test_parent_portal_only_exposes_linked_children()
    {
        DB::table('users')->insert([
            'id' => 2,
            'name' => 'Parent User',
            'username' => 'parent1',
            'password' => bcrypt('secret'),
            'status' => true,
        ]);
        DB::table('parent_student')->insert([
            'parent_user_id' => 2,
            'student_id' => 1,
            'relationship' => 'Father',
            'is_primary' => true,
        ]);

        $parent = User::find(2);
        Auth::login($parent);
        session(['user_role_id' => AppHelper::USER_PARENTS]);

        $view = app(ParentPortalController::class)->myChildren(
            Request::create('/parent-portal', 'GET', ['student_id' => 2])
        );

        $this->assertSame(1, $view->getData()['selectedChild']->id);
    }

    public function test_student_id_card_preview_and_print_renders_front_back_barcode_and_selected_cards()
    {
        $docController = app(DocumentController::class);

        $preview = $docController->idCards(Request::create('/documents/id-cards', 'GET', [
            'academic_year_id' => 1,
            'class_id' => 1,
            'section_id' => 1,
        ]));
        $this->assertCount(1, $preview->getData()['registrations']);

        $printResponse = $docController->idCardsPrint(Request::create('/documents/id-cards/print', 'GET', [
            'registration_ids' => [1],
        ]));
        $html = $printResponse->render();

        $this->assertStringContainsString('Student Identity Card', $html);
        $this->assertStringContainsString('Selamawit Tadesse', $html);
        $this->assertStringContainsString('TMHS-001', $html);
        $this->assertStringContainsString('2592001', $html);
        $this->assertStringContainsString('Student Card Terms', $html);
        $this->assertStringContainsString('<svg', $html);
    }
}
