<?php

namespace Tests\Feature;

use App\FeePaymentTransaction;
use App\Http\Controllers\Backend\FeeController;
use App\Http\Controllers\Backend\SettingsController;
use App\Http\Controllers\Backend\StudentAttendanceController;
use App\Http\Helpers\AppHelper;
use App\Services\AuditLogger;
use App\Services\EthiopianPaymentGatewayService;
use App\Services\SmsNotificationService;
use App\StudentAttendance;
use App\StudentFeeInvoice;
use App\StudentFeePayment;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class OnlinePaymentSmsAndAttendanceEditTest extends TestCase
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
            $table->boolean('force_logout')->default(false);
            $table->timestamp('email_verified_at')->nullable();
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
        });

        $schema->create('user_roles', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('role_id');
            $table->timestamps();
            $table->softDeletes();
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
            $table->string('status', 1)->default('1');
            $table->softDeletes();
        });

        $schema->create('i_classes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('status', 1)->default('1');
            $table->unsignedInteger('order')->default(0);
            $table->softDeletes();
        });

        $schema->create('sections', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->unsignedInteger('class_id');
            $table->string('status', 1)->default('1');
            $table->softDeletes();
        });

        $schema->create('students', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('name');
            $table->string('father_phone_no')->nullable();
            $table->string('mother_phone_no')->nullable();
            $table->string('guardian_phone_no')->nullable();
            $table->unsignedTinyInteger('sms_receive_no')->default(0);
            $table->string('status', 1)->default('1');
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
            $table->string('shift')->default('Morning');
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('student_fee_invoices', function (Blueprint $table) {
            $table->increments('id');
            $table->string('invoice_no', 40)->unique();
            $table->unsignedInteger('registration_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('fee_category_id')->nullable();
            $table->string('title', 180);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('status', 20)->default('UNPAID');
            $table->date('due_date')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('student_fee_payments', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('invoice_id');
            $table->string('receipt_no', 40)->unique();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 30)->default('CASH');
            $table->string('reference_no', 100)->nullable();
            $table->date('paid_at');
            $table->unsignedInteger('received_by')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('fee_payment_transactions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('invoice_id');
            $table->string('tx_ref', 80)->unique();
            $table->string('gateway', 30);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('ETB');
            $table->string('status', 20)->default('PENDING');
            $table->string('gateway_reference', 120)->nullable();
            $table->string('checkout_url', 500)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedInteger('initiated_by')->nullable();
            $table->text('raw_payload')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('parent_student', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('parent_user_id');
            $table->unsignedInteger('student_id');
            $table->string('relationship')->default('Guardian');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        $schema->create('sms_gateway_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->string('provider', 30)->default('twilio');
            $table->string('account_sid', 34);
            $table->text('auth_token');
            $table->string('from_number', 16);
            $table->string('sender_id', 60)->nullable();
            $table->string('api_url', 255)->nullable();
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });

        $schema->create('student_attendances', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('registration_id');
            $table->date('attendance_date');
            $table->dateTime('in_time');
            $table->dateTime('out_time');
            $table->string('staying_hour')->default('04:00');
            $table->string('status')->default('');
            $table->string('present', 1)->default('1');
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

        $schema->create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Cache::put('app_settings', [
            'academic_year' => 4,
            'shift_data' => json_encode([
                'Morning' => ['start' => '8:00 am', 'end' => '12:00 pm'],
            ]),
        ]);
        view()->share('errors', new ViewErrorBag());
    }

    public function test_chapa_online_checkout_authorization_and_idempotent_signed_webhook()
    {
        Notification::fake();

        config([
            'services.chapa.secret_key' => 'CHASECK_TEST-123456',
            'services.chapa.webhook_secret' => 'whsec-chapa-test',
            'services.chapa.base_url' => 'https://api.chapa.co/v1',
        ]);

        Http::fake([
            'https://api.chapa.co/v1/transaction/initialize' => Http::response([
                'status' => 'success',
                'data' => ['checkout_url' => 'https://checkout.chapa.co/checkout/test-session'],
            ], 200),
        ]);

        DB::table('roles')->insert([
            ['id' => AppHelper::USER_PARENTS, 'name' => 'Parents'],
        ]);
        DB::table('academic_years')->insert(['id' => 4, 'title' => '2019 E.C.', 'status' => '1']);
        DB::table('i_classes')->insert(['id' => 2, 'name' => 'Grade 9', 'status' => '1', 'order' => 1]);
        DB::table('sections')->insert(['id' => 2, 'name' => 'A', 'class_id' => 2, 'status' => '1']);
        DB::table('students')->insert([
            ['id' => 1, 'name' => 'Selamawit Tadesse', 'guardian_phone_no' => '+251911223344', 'status' => '1'],
            ['id' => 2, 'name' => 'Other Student', 'guardian_phone_no' => '+251911998877', 'status' => '1'],
        ]);
        DB::table('registrations')->insert([
            'id' => 1,
            'regi_no' => '269001',
            'student_id' => 1,
            'class_id' => 2,
            'section_id' => 2,
            'academic_year_id' => 4,
            'roll_no' => 100,
            'status' => '1',
        ]);

        $invoice = StudentFeeInvoice::create([
            'invoice_no' => 'INV-TEST-900',
            'registration_id' => 1,
            'student_id' => 1,
            'academic_year_id' => 4,
            'class_id' => 2,
            'title' => 'Term 1 Tuition',
            'subtotal' => 2500,
            'discount_amount' => 0,
            'net_amount' => 2500,
            'paid_amount' => 0,
            'status' => 'UNPAID',
        ]);

        $parent = User::create([
            'name' => 'Tadesse Parent',
            'username' => 'parent-chapa',
            'email' => 'parent@school.test',
            'password' => bcrypt('secret'),
            'status' => true,
        ]);
        $parent->email_verified_at = now();
        $parent->save();
        DB::table('parent_student')->insert(['parent_user_id' => $parent->id, 'student_id' => 1]);

        $otherParent = User::create([
            'name' => 'Unlinked Parent',
            'username' => 'parent-other',
            'email' => 'other@school.test',
            'password' => bcrypt('secret'),
            'status' => true,
        ]);

        $feeController = app(FeeController::class);
        $gatewayService = app(EthiopianPaymentGatewayService::class);
        $audit = app(AuditLogger::class);

        Auth::login($otherParent);
        session(['user_role_id' => AppHelper::USER_PARENTS]);
        try {
            $feeController->initiateOnlinePayment(
                Request::create("/fees/invoices/{$invoice->id}/pay-online", 'POST', ['gateway' => 'chapa']),
                $invoice->id,
                $gatewayService,
                $audit
            );
            $this->fail('Unlinked parent should not be able to pay another student invoice.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        Auth::login($parent);
        session(['user_role_id' => AppHelper::USER_PARENTS]);
        $redirect = $feeController->initiateOnlinePayment(
            Request::create("/fees/invoices/{$invoice->id}/pay-online", 'POST', ['gateway' => 'chapa']),
            $invoice->id,
            $gatewayService,
            $audit
        );
        $this->assertSame('https://checkout.chapa.co/checkout/test-session', $redirect->getTargetUrl());

        $tx = FeePaymentTransaction::firstOrFail();
        $this->assertSame('PENDING', $tx->status);

        // Invalid signature must be rejected with 403
        $badPayload = json_encode(['tx_ref' => $tx->tx_ref, 'status' => 'success']);
        $this->postJson(route('fees.webhook', 'chapa'), json_decode($badPayload, true), ['Chapa-Signature' => 'bad'])
            ->assertStatus(403);

        // Valid signed webhook settles invoice once and rejects duplicate credit
        $goodPayload = json_encode(['tx_ref' => $tx->tx_ref, 'status' => 'success', 'reference' => 'CHAPA-REF-777']);
        $sig = hash_hmac('sha256', $goodPayload, 'whsec-chapa-test');

        $webhookReq = Request::create('/payments/webhook/chapa', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_CHAPA_SIGNATURE' => $sig,
        ], $goodPayload);
        $res1 = $feeController->webhook($webhookReq, 'chapa', $gatewayService, $audit);
        $this->assertSame(200, $res1->getStatusCode());

        // Duplicate delivery must be a no-op
        $res2 = $feeController->webhook($webhookReq, 'chapa', $gatewayService, $audit);
        $this->assertSame(200, $res2->getStatusCode());

        $this->assertSame('PAID', $tx->fresh()->status);
        $this->assertSame('PAID', $invoice->fresh()->status);
        $this->assertSame(2500.0, (float) $invoice->fresh()->paid_amount);
        $this->assertSame(1, StudentFeePayment::count());
    }

    public function test_afromessage_sms_gateway_saves_encrypted_token_and_sends_to_ethiopian_number()
    {
        Http::fake([
            'https://api.afromessage.com/api/send' => Http::response(['acknowledge' => 'success'], 200),
        ]);

        $settingsController = new SettingsController();
        $res = $settingsController->smsGateway(Request::create('/settings/sms-gateway', 'POST', [
            'provider' => 'afromessage',
            'account_sid' => 'afro-id-123',
            'auth_token' => 'afro-secret-bearer',
            'sender_id' => 'TMHS',
            'enabled' => '1',
        ]));

        $this->assertSame(route('settings.sms_gateway'), $res->getTargetUrl());
        $this->assertSame('afromessage', DB::table('sms_gateway_settings')->value('provider'));
        $this->assertSame('afro-secret-bearer', Crypt::decrypt(DB::table('sms_gateway_settings')->value('auth_token')));

        $sms = app(SmsNotificationService::class);
        $this->assertTrue($sms->isConfigured());

        $sent = $sms->send('0911223344', 'Test AfroMessage alert');
        $this->assertTrue($sent['sent']);
        $this->assertSame('+251911223344', $sent['to']);
        $this->assertSame('afromessage', $sent['provider']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.afromessage.com/api/send'
                && $request['to'] === '+251911223344'
                && $request['sender'] === 'TMHS';
        });
    }

    public function test_bulk_attendance_edit_updates_presence_and_hours()
    {
        Notification::fake();

        DB::table('academic_years')->insert(['id' => 4, 'title' => '2019 E.C.', 'status' => '1']);
        DB::table('i_classes')->insert(['id' => 2, 'name' => 'Grade 9', 'status' => '1', 'order' => 1]);
        DB::table('sections')->insert(['id' => 2, 'name' => 'A', 'class_id' => 2, 'status' => '1']);
        DB::table('students')->insert(['id' => 1, 'name' => 'Selamawit Tadesse', 'status' => '1']);
        DB::table('registrations')->insert([
            'id' => 1,
            'regi_no' => '269001',
            'student_id' => 1,
            'class_id' => 2,
            'section_id' => 2,
            'academic_year_id' => 4,
            'roll_no' => 100,
            'shift' => 'Morning',
            'status' => '1',
        ]);
        DB::table('student_attendances')->insert([
            'id' => 10,
            'academic_year_id' => 4,
            'class_id' => 2,
            'registration_id' => 1,
            'attendance_date' => '2026-12-18',
            'in_time' => '2026-12-18 08:00:00',
            'out_time' => '2026-12-18 12:00:00',
            'staying_hour' => '04:00',
            'status' => '',
            'present' => '1',
        ]);

        $controller = new StudentAttendanceController();
        $editView = $controller->edit(Request::create('/student-attendance/edit', 'GET', [
            'academic_year' => 4,
            'class' => 2,
            'section' => 2,
            'attendance_date' => '18/12/2026',
        ]));
        $this->assertCount(1, $editView->getData()['attendances']);

        $updateRes = $controller->update(Request::create('/student-attendance/update', 'POST', [
            'academic_year' => 4,
            'class_id' => 2,
            'section_id' => 2,
            'attendance_date' => '18/12/2026',
            'attendanceIds' => [10],
            'status' => [10 => '0'],
        ]));

        $this->assertStringContainsString('student-attendance', $updateRes->getTargetUrl());
        $att = StudentAttendance::find(10);
        $this->assertSame('0', (string) $att->getAttributes()['present']);
        $this->assertSame('00:00:00', $att->staying_hour);
    }
}
