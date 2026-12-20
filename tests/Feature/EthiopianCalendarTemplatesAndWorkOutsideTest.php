<?php

namespace Tests\Feature;

use App\AcademicCalendarEvent;
use App\AcademicYear;
use App\Employee;
use App\NotificationTemplate;
use App\Services\EthiopianAcademicCalendarService;
use App\Services\NotificationTemplateService;
use App\User;
use App\WorkOutside;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EthiopianCalendarTemplatesAndWorkOutsideTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $schema = Schema::connection('sqlite');
        $schema->create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('phone_no')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->boolean('force_logout')->default(false);
            $table->enum('status', ['0', '1'])->default('1');
            $table->boolean('is_super_admin')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedInteger('created_by')->default(0);
            $table->unsignedInteger('updated_by')->default(0);
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->unique();
            $table->boolean('deletable')->default(true);
            $table->unsignedInteger('created_by')->default(0);
            $table->unsignedInteger('updated_by')->default(0);
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('user_roles', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('role_id');
            $table->unsignedInteger('created_by')->default(0);
            $table->unsignedInteger('updated_by')->default(0);
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slug');
            $table->string('name');
            $table->string('group')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('roles_permissions', function (Blueprint $table) {
            $table->unsignedInteger('role_id');
            $table->unsignedInteger('permission_id');
            $table->unsignedInteger('created_by')->default(0);
            $table->unsignedInteger('updated_by')->default(0);
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('users_permissions', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('permission_id');
            $table->unsignedInteger('created_by')->default(0);
            $table->unsignedInteger('updated_by')->default(0);
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('app_metas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('meta_key');
            $table->text('meta_value')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('academic_years', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 1)->default('1');
            $table->unsignedInteger('created_by')->default(0);
            $table->unsignedInteger('updated_by')->default(0);
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('employees', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedInteger('role_id')->nullable();
            $table->string('id_card')->nullable();
            $table->string('name');
            $table->string('designation')->nullable();
            $table->string('qualification')->nullable();
            $table->string('dob')->nullable();
            $table->string('gender')->nullable();
            $table->string('religion')->nullable();
            $table->string('email')->nullable();
            $table->string('phone_no')->nullable();
            $table->string('address')->nullable();
            $table->date('joining_date')->nullable();
            $table->date('leave_date')->nullable();
            $table->string('status', 1)->default('1');
            $table->unsignedInteger('created_by')->default(0);
            $table->unsignedInteger('updated_by')->default(0);
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('academic_calendar_events', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id')->nullable();
            $table->string('title', 200);
            $table->string('title_am', 200)->nullable();
            $table->date('event_date');
            $table->date('end_date')->nullable();
            $table->string('category', 40)->default('SCHOOL_EVENT');
            $table->boolean('is_holiday')->default(false);
            $table->boolean('is_ethiopian_holiday')->default(false);
            $table->text('description')->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->default(0);
            $table->unsignedInteger('updated_by')->default(0);
            $table->unsignedInteger('deleted_by')->nullable();
        });
        $schema->create('notification_templates', function (Blueprint $table) {
            $table->increments('id');
            $table->string('template_key', 60)->unique();
            $table->string('name', 150);
            $table->string('channel', 20)->default('SMS');
            $table->string('email_subject', 200)->nullable();
            $table->text('body_en');
            $table->text('body_am')->nullable();
            $table->string('preferred_language', 10)->default('en');
            $table->string('available_variables', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->default(0);
            $table->unsignedInteger('updated_by')->default(0);
            $table->unsignedInteger('deleted_by')->nullable();
        });
        $schema->create('work_outsides', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('employee_id');
            $table->date('work_date');
            $table->date('end_date')->nullable();
            $table->string('duty_type', 50)->default('FIELD_WORK');
            $table->string('destination', 200);
            $table->text('purpose');
            $table->string('document', 255)->nullable();
            $table->unsignedTinyInteger('status')->default(1);
            $table->unsignedInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->default(0);
            $table->unsignedInteger('updated_by')->default(0);
            $table->unsignedInteger('deleted_by')->nullable();
        });
        $schema->create('system_audit_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('actor_id')->nullable();
            $table->string('action', 120);
            $table->string('subject_type', 120)->nullable();
            $table->string('subject_id', 60)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('metadata')->nullable();
            $table->timestamps();
        });

        DB::table('app_metas')->insert([
            'meta_key' => 'institute_settings',
            'meta_value' => json_encode(['name' => 'TINISHU METTI HIGH SCHOOL']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        (new \RolesTableSeeder())->run();
        (new \PermissionTableSeeder())->run();

        // Register Gate definitions for permissions seeded in SQLite :memory:
        \App\Permission::get()->each(function ($permission) {
            \Illuminate\Support\Facades\Gate::define($permission->slug, function ($user) use ($permission) {
                return $user->is_super_admin ? true : $user->hasPermissionTo($permission);
            });
        });
    }

    private function makeSuperAdmin(): User
    {
        $user = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin_eth',
            'email' => 'superadmin_eth@example.com',
            'phone_no' => '0911000001',
            'password' => Hash::make('secret123'),
            'status' => '1',
        ]);
        $user->is_super_admin = true;
        $user->email_verified_at = now();
        $user->two_factor_secret = 'configured-for-route-test';
        $user->two_factor_confirmed_at = now();
        $user->save();

        return $user;
    }

    private function makeStudentUser(): User
    {
        $user = User::create([
            'name' => 'Student User',
            'username' => 'student_eth',
            'email' => 'student_eth@example.com',
            'phone_no' => '0911000002',
            'password' => Hash::make('secret123'),
            'status' => '1',
        ]);
        $user->email_verified_at = now();
        $user->save();

        DB::table('user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    public function test_ethiopian_academic_calendar_seeds_holidays_supports_custom_events_and_enforces_permissions()
    {
        $year = AcademicYear::create([
            'title' => '2019 E.C',
            'start_date' => '2026-09-11',
            'end_date' => '2027-07-08',
            'status' => '1',
        ]);

        $admin = $this->makeSuperAdmin();
        $student = $this->makeStudentUser();

        // Seeding Ethiopian holidays + MoE schedule
        $this->actingAs($admin)
            ->withSession(['two_factor.verified_user_id' => $admin->id])
            ->post('/settings/academic-calendar/seed-ethiopian', [
                'academic_year_id' => $year->id,
            ])
            ->assertRedirect(route('settings.academic_calendar', ['academic_year_id' => $year->id]));

        $seededCount = AcademicCalendarEvent::where('academic_year_id', $year->id)->count();
        $this->assertGreaterThanOrEqual(12, $seededCount);
        $this->assertDatabaseHas('academic_calendar_events', [
            'academic_year_id' => $year->id,
            'title' => 'Enkutatash (Ethiopian New Year)',
            'is_holiday' => 1,
            'is_ethiopian_holiday' => 1,
        ]);

        // Re-seeding is idempotent (no duplicates)
        $insertedSecondRun = app(EthiopianAcademicCalendarService::class)->seedStandardEventsForAcademicYear($year);
        $this->assertSame(0, $insertedSecondRun);

        // Adding a custom event
        $this->actingAs($admin)
            ->withSession(['two_factor.verified_user_id' => $admin->id])
            ->post('/settings/academic-calendar', [
                'academic_year_id' => $year->id,
                'category' => 'SCHOOL_EVENT',
                'title' => 'Parents Orientation Day',
                'title_am' => 'የወላጆች ውይይት ቀን',
                'event_date' => '25/09/2026',
                'is_holiday' => '0',
                'description' => 'Grade 9-12 parent orientation',
            ])
            ->assertRedirect(route('settings.academic_calendar', ['academic_year_id' => $year->id]));

        $custom = AcademicCalendarEvent::where('title', 'Parents Orientation Day')->first();
        $this->assertNotNull($custom);

        // Student can view calendar read-only, cannot create/seed/delete
        $this->flushSession();
        $this->actingAs($student)
            ->withSession(['user_role_id' => 3])
            ->get('/settings/academic-calendar?academic_year_id=' . $year->id)
            ->assertOk()
            ->assertSee('Enkutatash (Ethiopian New Year)')
            ->assertSee('Parents Orientation Day');

        $this->actingAs($student)
            ->withSession(['user_role_id' => 3])
            ->post('/settings/academic-calendar', [
                'academic_year_id' => $year->id,
                'category' => 'SCHOOL_EVENT',
                'title' => 'Unauthorized',
                'event_date' => '26/09/2026',
            ])
            ->assertForbidden();

        // Admin deletes custom event
        $this->flushSession();
        $this->actingAs($admin)
            ->withSession(['two_factor.verified_user_id' => $admin->id])
            ->post('/settings/academic-calendar/' . $custom->id . '/delete')
            ->assertRedirect(route('settings.academic_calendar', ['academic_year_id' => $year->id]));

        $this->assertSoftDeleted('academic_calendar_events', ['id' => $custom->id]);
    }

    public function test_notification_templates_support_amharic_bilingual_rendering_and_disable_toggle()
    {
        $admin = $this->makeSuperAdmin();

        $this->actingAs($admin)
            ->withSession(['two_factor.verified_user_id' => $admin->id])
            ->get('/settings/templates')
            ->assertOk()
            ->assertSee('Alert Categories')
            ->assertSee('Live Sample Preview')
            ->assertSee('student_absent')
            ->assertSee('fee_payment_receipt')
            ->assertSee('exam_result_published');

        $absentTpl = NotificationTemplate::where('template_key', 'student_absent')->firstOrFail();

        // Switch to bilingual English + Amharic
        $this->actingAs($admin)
            ->withSession(['two_factor.verified_user_id' => $admin->id])
            ->post('/settings/templates/' . $absentTpl->id, [
                'channel' => 'SMS',
                'preferred_language' => 'both',
                'email_subject' => 'Absence: {student_name}',
                'body_en' => 'Absent ({school_name}): {student_name} on {date}',
                'body_am' => 'መቅረት ({school_name}): {student_name} በ {date}',
                'is_active' => '1',
            ])
            ->assertRedirect(route('settings.templates'));

        $service = app(NotificationTemplateService::class);
        $rendered = $service->render('student_absent', [
            'student_name' => 'Selamawit Tadesse',
            'date' => '20/12/2026',
        ]);
        $this->assertSame(
            'Absent (TINISHU METTI HIGH SCHOOL): Selamawit Tadesse on 20/12/2026 / መቅረት (TINISHU METTI HIGH SCHOOL): Selamawit Tadesse በ 20/12/2026',
            $rendered
        );

        // Disabling suppresses template output
        $this->actingAs($admin)
            ->withSession(['two_factor.verified_user_id' => $admin->id])
            ->post('/settings/templates/' . $absentTpl->id, [
                'channel' => 'SMS',
                'preferred_language' => 'en',
                'email_subject' => 'Absence',
                'body_en' => 'Absent: {student_name}',
                'body_am' => '',
            ])
            ->assertRedirect(route('settings.templates'));

        $this->assertNull($service->render('student_absent', ['student_name' => 'Selamawit']));

        // Reset restores Ethiopian default
        $this->actingAs($admin)
            ->withSession(['two_factor.verified_user_id' => $admin->id])
            ->post('/settings/templates/' . $absentTpl->id . '/reset')
            ->assertRedirect(route('settings.templates'));

        $this->assertTrue((bool) $absentTpl->fresh()->is_active);
    }

    public function test_hrm_work_outside_workflow_creates_filters_approves_and_deletes_records()
    {
        $admin = $this->makeSuperAdmin();

        $employee = Employee::create([
            'id_card' => 'TMHS-T01',
            'name' => 'Abebe Kebede',
            'designation' => 'Teacher',
            'qualification' => 'BSc Physics',
            'dob' => '1990-05-12',
            'gender' => '1',
            'religion' => '1',
            'email' => 'abebe_wo@example.com',
            'phone_no' => '0922373958',
            'address' => 'Metti',
            'joining_date' => '01/09/2026',
            'status' => '1',
        ]);

        $this->actingAs($admin)
            ->withSession(['two_factor.verified_user_id' => $admin->id])
            ->post('/hrm/work-outside', [
                'employee_id' => $employee->id,
                'duty_type' => 'WOREDA_ZONE_MEETING',
                'destination' => 'Majang Zone Education Office',
                'work_date' => '20/12/2026',
                'end_date' => '21/12/2026',
                'purpose' => 'Curriculum review workshop for Grade 11-12 physics.',
            ])
            ->assertRedirect(route('hrm.work_outside.index'));

        $record = WorkOutside::where('employee_id', $employee->id)->first();
        $this->assertNotNull($record);
        $this->assertSame(WorkOutside::STATUS_PENDING, (int) $record->status);

        $this->actingAs($admin)
            ->withSession(['two_factor.verified_user_id' => $admin->id])
            ->get('/hrm/work-outside?duty_type=WOREDA_ZONE_MEETING')
            ->assertOk()
            ->assertSee('Abebe Kebede')
            ->assertSee('Majang Zone Education Office');

        $this->actingAs($admin)
            ->withSession(['two_factor.verified_user_id' => $admin->id])
            ->post('/hrm/work-outside/' . $record->id . '/status', [
                'status' => WorkOutside::STATUS_APPROVED,
            ])
            ->assertRedirect(route('hrm.work_outside.index'));

        $this->assertSame(WorkOutside::STATUS_APPROVED, (int) $record->fresh()->status);

        $this->actingAs($admin)
            ->withSession(['two_factor.verified_user_id' => $admin->id])
            ->post('/hrm/work-outside/' . $record->id . '/delete')
            ->assertRedirect(route('hrm.work_outside.index'));

        $this->assertSoftDeleted('work_outsides', ['id' => $record->id]);
    }
}
