<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\OperationalExportController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Helpers\AppHelper;
use App\Services\AuditLogger;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserRoleFilterTest extends TestCase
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
            $table->string('phone_no')->nullable();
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

        $schema->create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('roles_permissions', function (Blueprint $table) {
            $table->unsignedInteger('role_id');
            $table->unsignedInteger('permission_id');
            $table->timestamps();
        });

        $schema->create('users_permissions', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('permission_id');
            $table->timestamps();
        });

        $schema->create('app_metas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('meta_key');
            $table->text('meta_value')->nullable();
            $table->timestamps();
            $table->softDeletes();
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

        DB::table('roles')->insert([
            ['id' => AppHelper::USER_ADMIN, 'name' => 'Admin'],
            ['id' => AppHelper::USER_TEACHER, 'name' => 'Teacher'],
            ['id' => AppHelper::USER_STUDENT, 'name' => 'Student'],
            ['id' => AppHelper::USER_PARENTS, 'name' => 'Parents'],
            ['id' => AppHelper::USER_ACCOUNTANT, 'name' => 'Accountant'],
        ]);

        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Admin User', 'username' => 'admin1', 'email' => 'a@test.et', 'password' => bcrypt('secret'), 'is_super_admin' => true, 'status' => true],
            ['id' => 2, 'name' => 'Teacher One', 'username' => 'teacher1', 'email' => 't@test.et', 'password' => bcrypt('secret'), 'is_super_admin' => false, 'status' => true],
            ['id' => 3, 'name' => 'Student One', 'username' => 'student1', 'email' => 's@test.et', 'password' => bcrypt('secret'), 'is_super_admin' => false, 'status' => true],
            ['id' => 4, 'name' => 'Parent One', 'username' => 'parent1', 'email' => 'p@test.et', 'password' => bcrypt('secret'), 'is_super_admin' => false, 'status' => true],
            ['id' => 5, 'name' => 'Accountant One', 'username' => 'acc1', 'email' => 'acc@test.et', 'password' => bcrypt('secret'), 'is_super_admin' => false, 'status' => true],
        ]);

        DB::table('user_roles')->insert([
            ['user_id' => 1, 'role_id' => AppHelper::USER_ADMIN],
            ['user_id' => 2, 'role_id' => AppHelper::USER_TEACHER],
            ['user_id' => 3, 'role_id' => AppHelper::USER_STUDENT],
            ['user_id' => 4, 'role_id' => AppHelper::USER_PARENTS],
            ['user_id' => 5, 'role_id' => AppHelper::USER_ACCOUNTANT],
        ]);

        DB::table('permissions')->insert(['id' => 1, 'name' => 'User Index', 'slug' => 'user.index']);
        DB::table('roles_permissions')->insert(['role_id' => AppHelper::USER_ADMIN, 'permission_id' => 1]);

        Auth::login(User::find(1));
        session(['user_role_id' => AppHelper::USER_ADMIN]);
        Cache::flush();
    }

    public function test_non_admin_user_scope_filters_by_role_and_never_returns_admin()
    {
        $all = User::nonAdminWithRole('')->pluck('users.username')->all();
        $teachers = User::nonAdminWithRole((string) AppHelper::USER_TEACHER)->pluck('users.username')->all();
        $students = User::nonAdminWithRole((string) AppHelper::USER_STUDENT)->pluck('users.username')->all();
        $parents = User::nonAdminWithRole((string) AppHelper::USER_PARENTS)->pluck('users.username')->all();
        $staff = User::nonAdminWithRole('staff')->pluck('users.username')->all();
        $adminAttempt = User::nonAdminWithRole((string) AppHelper::USER_ADMIN)->pluck('users.username')->all();

        $this->assertEqualsCanonicalizing(['teacher1', 'student1', 'parent1', 'acc1'], $all);
        $this->assertSame(['teacher1'], $teachers);
        $this->assertSame(['student1'], $students);
        $this->assertSame(['parent1'], $parents);
        $this->assertSame(['acc1'], $staff);
        $this->assertNotContains('admin1', $adminAttempt);
    }

    public function test_user_controller_index_and_create_respect_role_filter()
    {
        $controller = app(UserController::class);

        $indexView = $controller->index(Request::create('/user', 'GET', ['role' => AppHelper::USER_PARENTS]));
        $data = $indexView->getData();
        $this->assertSame((string) AppHelper::USER_PARENTS, $data['selectedRole']);
        $this->assertSame('Parents', $data['roleLabel']);
        $this->assertSame(['parent1'], $data['users']->pluck('username')->all());

        $createView = $controller->create(Request::create('/user/create', 'GET', ['role' => AppHelper::USER_TEACHER]));
        $this->assertSame(AppHelper::USER_TEACHER, $createView->getData()['role']);

        $adminCreateView = $controller->create(Request::create('/user/create', 'GET', ['role' => AppHelper::USER_ADMIN]));
        $this->assertNull($adminCreateView->getData()['role']);
    }

    public function test_user_print_export_respects_role_filter()
    {
        $view = app(OperationalExportController::class)->usersPrint(
            Request::create('/user/export/print', 'GET', ['role' => AppHelper::USER_STUDENT]),
            app(AuditLogger::class)
        );

        $rows = $view->getData()['rows'];
        $this->assertCount(1, $rows);
        $this->assertSame('student1', $rows[0][1]);
    }
}
