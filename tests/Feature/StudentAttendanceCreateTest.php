<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\StudentAttendanceController;
use App\Http\Helpers\AppHelper;
use App\StudentAttendance;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class StudentAttendanceCreateTest extends TestCase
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
        });

        $schema->create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('group')->default('Academic');
            $table->timestamps();
        });

        $schema->create('roles_permissions', function (Blueprint $table) {
            $table->unsignedInteger('role_id');
            $table->unsignedInteger('permission_id');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('users_permissions', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('permission_id');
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

        $schema->create('i_classes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->boolean('status')->default(true);
            $table->unsignedInteger('order')->default(0);
            $table->softDeletes();
        });

        $schema->create('sections', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->unsignedInteger('class_id');
            $table->boolean('status')->default(true);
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
            $table->boolean('status')->default(true);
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

        $schema->create('sms_gateway_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });

        Cache::put('app_settings', [
            'academic_year' => 4,
            'shift_data' => json_encode([
                'Morning' => ['start' => '8:00 am', 'end' => '12:00 pm'],
            ]),
        ]);
    }

    public function test_student_attendance_create_page_has_empty_sections_on_initial_load()
    {
        $response = (new StudentAttendanceController())->create(
            Request::create('/student-attendance/create', 'GET')
        );

        $this->assertSame([], $response->getData()['sections']);
    }

    public function test_student_attendance_entry_view_renders_independent_header_checkboxes_only_and_store_persists_presence()
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin-att',
            'email' => 'att@school.test',
            'password' => bcrypt('secret'),
            'status' => true,
        ]);
        $user->is_super_admin = true;
        $user->save();
        Auth::login($user);

        DB::table('i_classes')->insert(['id' => 2, 'name' => 'Grade 9', 'status' => 1, 'order' => 1]);
        DB::table('sections')->insert(['id' => 2, 'name' => 'A', 'class_id' => 2, 'status' => 1]);
        DB::table('students')->insert(['id' => 1, 'name' => 'Selamawit Tadesse Bekele', 'status' => 1]);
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

        $controller = new StudentAttendanceController();
        $entryView = $controller->create(Request::create('/student-attendance/create', 'POST', [
            'class_id' => 2,
            'section_id' => 2,
            'attendance_date' => '18/12/2026',
        ]));

        view()->share('errors', new ViewErrorBag());
        $html = view('backend.attendance.student.add', $entryView->getData())->render();
        $this->assertStringContainsString('id="presentHeaderToggle" class="notMe"', $html);
        $this->assertStringContainsString('id="toggleCheckboxes"', $html);
        $this->assertStringContainsString('data-name="present[1]"', $html);
        $this->assertStringNotContainsString(' name="present[1]"', $html);
        $this->assertStringNotContainsString('type="checkbox" name="present[1]"', $html);

        $storePresent = $controller->store(Request::create('/student-attendance/store', 'POST', [
            'class_id' => 2,
            'section_id' => 2,
            'attendance_date' => '18/12/2026',
            'registrationIds' => [1],
            'present' => [1 => '1'],
        ]));
        $this->assertSame(route('student_attendance.create'), $storePresent->getTargetUrl());
        $this->assertSame('1', (string) StudentAttendance::first()->getAttributes()['present']);

        $controller->store(Request::create('/student-attendance/store', 'POST', [
            'class_id' => 2,
            'section_id' => 2,
            'attendance_date' => '19/12/2026',
            'registrationIds' => [1],
        ]));
        $this->assertSame('0', (string) StudentAttendance::orderBy('id', 'desc')->first()->getAttributes()['present']);

        $listResponse = $controller->index(Request::create('/student-attendance', 'GET', [
            'class' => 2,
            'section' => 2,
            'attendance_date' => '18/12/2026',
            'academic_year' => 4,
        ]));
        $listHtml = $listResponse->render();
        $this->assertStringContainsString('Selamawit Tadesse Bekele', $listHtml);
        $this->assertStringContainsString('Edit Sheet', $listHtml);
    }
}
