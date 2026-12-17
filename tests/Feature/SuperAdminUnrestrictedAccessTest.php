<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\ParentPortalController;
use App\Http\Controllers\Backend\PublicController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Helpers\AppHelper;
use App\Role;
use App\User;
use App\UserRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SuperAdminUnrestrictedAccessTest extends TestCase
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
            $table->timestamp('email_verified_at')->nullable();
            $table->string('phone_no')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->boolean('status')->default(true);
            $table->boolean('is_super_admin')->default(false);
            $table->boolean('force_logout')->default(false);
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('two_factor_last_used_counter')->nullable();
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->timestamp('login_failure_window_started_at')->nullable();
            $table->timestamp('locked_until')->nullable();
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

        $schema->create('students', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('name');
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('regi_no')->nullable();
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('class_id')->nullable();
            $table->unsignedInteger('section_id')->nullable();
            $table->unsignedInteger('academic_year_id')->nullable();
            $table->integer('roll_no')->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('student_fee_invoices', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('student_id');
            $table->string('invoice_no')->nullable();
            $table->string('title')->nullable();
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);
            $table->string('status')->default('UNPAID');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('announcements', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('audience')->default('ALL');
            $table->string('status', 1)->default('1');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('employees', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('name');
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

        $schema->create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        $schema->create('system_audit_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('actor_id')->nullable()->index();
            $table->string('action')->index();
            $table->string('subject_type')->nullable();
            $table->string('subject_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        DB::table('roles')->insert([
            ['id' => AppHelper::USER_ADMIN, 'name' => 'Admin', 'deletable' => false],
            ['id' => AppHelper::USER_TEACHER, 'name' => 'Teacher', 'deletable' => false],
            ['id' => AppHelper::USER_STUDENT, 'name' => 'Student', 'deletable' => false],
            ['id' => AppHelper::USER_PARENTS, 'name' => 'Parents', 'deletable' => false],
        ]);
    }

    public function test_superadmin_bypasses_role_and_email_verification_middleware()
    {
        Route::get('/test-superadmin-role-verified', function () {
            return 'unrestricted';
        })->middleware(['auth', 'verified', 'role:Teacher,teacher.only']);

        $superAdmin = User::create([
            'name' => 'Unverified Super Admin',
            'username' => 'superadmin-bypass',
            'email' => 'super@school.test',
            'password' => bcrypt('secret123'),
        ]);
        $superAdmin->is_super_admin = true;
        $superAdmin->force_logout = false;
        $superAdmin->save();
        UserRole::create(['user_id' => $superAdmin->id, 'role_id' => AppHelper::USER_ADMIN]);

        $this->actingAs($superAdmin)
            ->get('/test-superadmin-role-verified')
            ->assertOk()
            ->assertSeeText('unrestricted');

        $regularTeacher = User::create([
            'name' => 'Verified Non Admin',
            'username' => 'regular-user',
            'email' => 'regular@school.test',
            'password' => bcrypt('secret123'),
        ]);
        UserRole::create(['user_id' => $regularTeacher->id, 'role_id' => AppHelper::USER_ADMIN]);

        $this->actingAs($regularTeacher)
            ->get('/test-superadmin-role-verified')
            ->assertRedirect(route('verification.notice'));

        $regularTeacher->email_verified_at = now();
        $regularTeacher->save();

        $this->actingAs($regularTeacher)
            ->get('/test-superadmin-role-verified')
            ->assertForbidden();
    }

    public function test_superadmin_can_access_parent_portal_and_student_profile_without_abort()
    {
        DB::table('students')->insert([
            'id' => 1,
            'name' => 'Selamawit Tadesse Bekele',
            'status' => true,
        ]);

        $superAdmin = User::create([
            'name' => 'Primary Super Admin',
            'username' => 'super-portal',
            'email' => 'portal@school.test',
            'password' => bcrypt('secret123'),
        ]);
        $superAdmin->is_super_admin = true;
        $superAdmin->save();

        Auth::login($superAdmin);
        session(['user_role_id' => AppHelper::USER_ADMIN]);

        $portalView = app(ParentPortalController::class)->myChildren(
            Request::create('/parent-portal', 'GET')
        );
        $this->assertSame('backend.parents.portal', $portalView->getName());
        $this->assertSame('Selamawit Tadesse Bekele', $portalView->getData()['selectedChild']->name);

        $profileResponse = (new PublicController())->studentProfile(
            Request::create('/st-profile', 'GET')
        );
        $this->assertSame(route('student.index'), $profileResponse->getTargetUrl());

        $regularAdmin = User::create([
            'name' => 'Regular Admin',
            'username' => 'regular-portal',
            'email' => 'regportal@school.test',
            'password' => bcrypt('secret123'),
        ]);
        Auth::login($regularAdmin);
        session(['user_role_id' => AppHelper::USER_ADMIN]);

        try {
            app(ParentPortalController::class)->myChildren(Request::create('/parent-portal', 'GET'));
            $this->fail('Expected non-superadmin Admin to be denied parent portal.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        try {
            (new PublicController())->studentProfile(Request::create('/st-profile', 'GET'));
            $this->fail('Expected non-superadmin Admin to be denied student self profile.');
        } catch (HttpException $exception) {
            $this->assertSame(401, $exception->getStatusCode());
        }
    }

    public function test_superadmin_can_manage_admin_role_users_and_see_admin_role_edit_button()
    {
        Mail::fake();
        Notification::fake();
        config(['queue.default' => 'sync']);
        Cache::flush();

        $superAdmin = User::create([
            'name' => 'Root Super Admin',
            'username' => 'root-super',
            'email' => 'root@school.test',
            'password' => bcrypt('secret123'),
        ]);
        $superAdmin->is_super_admin = true;
        $superAdmin->email_verified_at = now();
        $superAdmin->save();
        UserRole::create(['user_id' => $superAdmin->id, 'role_id' => AppHelper::USER_ADMIN]);

        Auth::login($superAdmin);
        session(['user_role_id' => AppHelper::USER_ADMIN]);

        $controller = app(UserController::class);
        $createView = $controller->create(Request::create('/user/create', 'GET'));
        $this->assertArrayHasKey(AppHelper::USER_ADMIN, $createView->getData()['roles']->toArray());

        $response = $this->actingAs($superAdmin)
            ->withSession([
                'user_role_id' => AppHelper::USER_ADMIN,
                'two_factor.setup_prompted_user_id' => $superAdmin->id,
            ])
            ->post(route('user.store'), [
                'name' => 'Abebe Bikila Tadesse',
                'email' => 'abebe.admin@school.test',
                'username' => 'abebeadmin',
                'password' => 'secret1234',
                'phone_no' => '+251911000001',
                'role_id' => AppHelper::USER_ADMIN,
            ]);

        $response->assertRedirect(route('user.create'));
        $this->assertNull(session('error'), 'Unexpected error: ' . session('error'));
        $response->assertSessionHas('success', 'User added!');

        $created = User::where('username', 'abebeadmin')->firstOrFail();
        $this->assertSame(
            AppHelper::USER_ADMIN,
            (int) UserRole::where('user_id', $created->id)->value('role_id')
        );

        $editView = $controller->edit($created->id);
        $this->assertSame($created->id, $editView->getData()['user']->id);

        $statusResult = $controller->changeStatus(
            Request::create('/user/status/' . $created->id, 'POST', ['status' => '0']),
            $created->id
        );
        $this->assertTrue($statusResult['success']);

        Gate::before(function ($user) {
            return $user->is_super_admin ? true : null;
        });
        $rolesHtml = view('backend.role.list', ['roles' => Role::get()])->render();
        $this->assertStringContainsString(route('user.role_update', AppHelper::USER_ADMIN), $rolesHtml);
    }

    public function test_partial_user_queries_do_not_poison_superadmin_cache_on_login()
    {
        Cache::flush();

        $superAdmin = User::create([
            'name' => 'Cache Test Super Admin',
            'username' => 'cache-super',
            'email' => 'cachesuper@school.test',
            'password' => bcrypt('secret123'),
        ]);
        $superAdmin->is_super_admin = true;
        $superAdmin->email_verified_at = now();
        $superAdmin->force_logout = false;
        $superAdmin->save();
        UserRole::create(['user_id' => $superAdmin->id, 'role_id' => AppHelper::USER_ADMIN]);

        // Simulate a partial User query like LoginLockoutService::lockedUntil() and a poisoned cache entry.
        Cache::forget("user.{$superAdmin->id}");
        $partial = User::where('username', 'cache-super')->first(['id', 'locked_until']);
        $this->assertNotNull($partial);
        $this->assertNull(Cache::get("user.{$superAdmin->id}"));

        // Even if a partial model was somehow cached before, CacheUserProvider must recover the full user.
        Cache::put("user.{$superAdmin->id}", $partial, now()->addMinutes(5));

        $loginResponse = $this->post(route('login'), [
            'username' => 'cache-super',
            'password' => 'secret123',
        ]);
        $loginResponse->assertRedirect(route('two_factor.settings'));

        $this->get(route('two_factor.settings'))
            ->assertOk()
            ->assertSeeText('Set up an authenticator app');
    }
}
