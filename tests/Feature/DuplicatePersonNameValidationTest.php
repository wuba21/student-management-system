<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\EmployeeController;
use App\Http\Controllers\Backend\StudentController;
use App\Http\Controllers\Backend\TeacherController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Helpers\AppHelper;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DuplicatePersonNameValidationTest extends TestCase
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

        $schema->create('employees', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedInteger('role_id')->default(AppHelper::USER_TEACHER);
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
            $table->string('joining_date')->nullable();
            $table->integer('order')->default(1);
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
            $table->string('dob')->nullable();
            $table->unsignedTinyInteger('gender')->default(1);
            $table->string('nationality', 50)->default('Ethiopian');
            $table->string('email')->nullable();
            $table->string('phone_no')->nullable();
            $table->string('permanent_address')->nullable();
            $table->string('status', 1)->default('1');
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
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('i_classes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->integer('numeric_value');
            $table->boolean('have_selective_subject')->default(false);
            $table->integer('max_selective_subject')->default(0);
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('sections', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->unsignedInteger('class_id');
            $table->integer('capacity')->default(40);
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('regi_no')->nullable();
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('section_id');
            $table->unsignedInteger('academic_year_id');
            $table->string('card_no')->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('marks', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('registration_id');
        });

        DB::table('roles')->insert([
            ['id' => AppHelper::USER_ADMIN, 'name' => 'Admin'],
            ['id' => AppHelper::USER_TEACHER, 'name' => 'Teacher'],
            ['id' => AppHelper::USER_STUDENT, 'name' => 'Student'],
            ['id' => AppHelper::USER_PARENTS, 'name' => 'Parents'],
        ]);

        DB::table('users')->insert([
            ['id' => 1, 'name' => 'System Super Admin', 'username' => 'admin1', 'email' => 'admin@metti.et', 'password' => bcrypt('secret'), 'is_super_admin' => true, 'status' => true],
            ['id' => 2, 'name' => 'Bekele Tadesse Alemu', 'username' => 'parent_bekele', 'email' => 'bekele@metti.et', 'password' => bcrypt('secret'), 'is_super_admin' => false, 'status' => true],
            ['id' => 3, 'name' => 'Hanna Tesfaye Worku', 'username' => 'teacher_hanna', 'email' => 'hanna@metti.et', 'password' => bcrypt('secret'), 'is_super_admin' => false, 'status' => true],
            ['id' => 4, 'name' => 'Dawit Lemma Gemechu', 'username' => 'student_dawit', 'email' => 'dawit@metti.et', 'password' => bcrypt('secret'), 'is_super_admin' => false, 'status' => true],
        ]);
        DB::table('user_roles')->insert([
            ['user_id' => 1, 'role_id' => AppHelper::USER_ADMIN],
            ['user_id' => 2, 'role_id' => AppHelper::USER_PARENTS],
            ['user_id' => 3, 'role_id' => AppHelper::USER_TEACHER],
            ['user_id' => 4, 'role_id' => AppHelper::USER_STUDENT],
        ]);
        DB::table('employees')->insert([
            'id' => 1,
            'user_id' => 3,
            'role_id' => AppHelper::EMP_TEACHER,
            'id_card' => 'EMP-001',
            'name' => 'Hanna Tesfaye Worku',
            'status' => '1',
        ]);
        DB::table('students')->insert([
            'id' => 1,
            'user_id' => 4,
            'name' => 'Dawit Lemma Gemechu',
            'status' => '1',
        ]);
        DB::table('academic_years')->insert(['id' => 1, 'title' => '2019 E.C.', 'status' => '1']);
        DB::table('i_classes')->insert(['id' => 1, 'name' => 'Grade 9', 'numeric_value' => 9, 'status' => '1']);
        DB::table('sections')->insert(['id' => 1, 'name' => 'A', 'class_id' => 1, 'capacity' => 40, 'status' => '1']);
        DB::table('registrations')->insert([
            'id' => 1,
            'regi_no' => '2691001',
            'student_id' => 1,
            'class_id' => 1,
            'section_id' => 1,
            'academic_year_id' => 1,
            'status' => '1',
        ]);

        Auth::login(User::find(1));
        session(['user_role_id' => AppHelper::USER_ADMIN]);
        Cache::flush();
    }

    public function test_duplicate_full_name_is_rejected_for_student_teacher_employee_and_parent()
    {
        // Duplicate student name (case & extra spaces normalized)
        try {
            app(StudentController::class)->store(Request::create('/student', 'POST', [
                'name' => '  dawit   lemma   gemechu ',
                'dob' => '12/05/2010',
                'gender' => 1,
                'nationality' => 'Ethiopian',
                'permanent_address' => 'Metti Town',
                'academic_year' => 1,
                'class_id' => 1,
                'section_id' => 1,
                'core_subjects' => [1],
                'sms_receive_no' => 1,
            ]));
            $this->fail('Expected duplicate student full name to be rejected.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('already exists', $e->errors()['name'][0]);
        }

        // Duplicate teacher name
        try {
            app(TeacherController::class)->store(Request::create('/teacher', 'POST', [
                'name' => 'HANNA TESFAYE WORKU',
                'designation' => 11,
                'dob' => '12/05/1990',
                'gender' => 2,
                'religion' => 3,
                'email' => 'hanna2@metti.et',
                'phone_no' => '0911223344',
                'id_card' => 'EMP-999',
                'joining_date' => '01/09/2026',
                'username' => 'hanna_dup',
                'password' => 'secret123',
                'order' => 1,
            ]));
            $this->fail('Expected duplicate teacher full name to be rejected.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('already exists', $e->errors()['name'][0]);
        }

        // Duplicate parent/user name
        try {
            app(UserController::class)->store(Request::create('/user', 'POST', [
                'name' => 'bekele  tadesse alemu',
                'email' => 'bekele2@metti.et',
                'username' => 'bekele_dup',
                'password' => 'secret1234',
                'role_id' => AppHelper::USER_PARENTS,
            ]));
            $this->fail('Expected duplicate parent full name to be rejected.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('already exists', $e->errors()['name'][0]);
        }

        // Duplicate employee name matching an existing student/parent/teacher
        try {
            app(EmployeeController::class)->store(Request::create('/hrm/employee', 'POST', [
                'name' => 'Bekele Tadesse Alemu',
                'designation' => 15,
                'dob' => '12/05/1988',
                'gender' => 1,
                'religion' => 3,
                'phone_no' => '0911223355',
                'id_card' => 'EMP-888',
                'joining_date' => '01/09/2026',
                'order' => 2,
            ]));
            $this->fail('Expected duplicate employee full name to be rejected.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('already exists', $e->errors()['name'][0]);
        }
    }

    public function test_different_grandfather_name_is_allowed_and_self_update_is_allowed()
    {
        $this->assertNull(AppHelper::findDuplicatePersonNameError('Dawit Lemma Chala'));

        // Self-update for Parent/User should succeed without colliding with self
        $response = app(UserController::class)->update(Request::create('/user/2', 'PATCH', [
            'name' => 'Bekele Tadesse Alemu',
            'email' => 'bekele@metti.et',
            'phone_no' => '0911000001',
            'role_id' => AppHelper::USER_PARENTS,
        ]), 2);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('0911000001', User::find(2)->phone_no);
    }
}
