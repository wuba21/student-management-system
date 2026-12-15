<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\StudentController;
use App\Http\Helpers\AppHelper;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ManualStudentEnrollmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        Cache::put('app_settings', ['academic_year' => 1, 'institute_type' => 1], 60);

        Schema::create('academic_years', function (Blueprint $table) {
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
        Schema::create('i_classes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->integer('numeric_value');
            $table->integer('order')->default(0);
            $table->boolean('have_selective_subject')->default(false);
            $table->integer('max_selective_subject')->default(0);
            $table->boolean('have_elective_subject')->default(false);
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });
        Schema::create('sections', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->unsignedInteger('class_id');
            $table->integer('capacity')->default(30);
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });
        Schema::create('students', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('name');
            $table->string('nick_name')->nullable();
            $table->string('dob', 10)->nullable();
            $table->unsignedTinyInteger('gender');
            $table->unsignedTinyInteger('religion')->nullable();
            $table->unsignedTinyInteger('blood_group')->nullable();
            $table->string('nationality', 50)->nullable();
            $table->string('photo')->nullable();
            $table->string('email')->nullable();
            $table->string('phone_no')->nullable();
            $table->string('extra_activity')->nullable();
            $table->text('note')->nullable();
            $table->string('father_name')->nullable();
            $table->string('father_phone_no')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('mother_phone_no')->nullable();
            $table->string('guardian')->nullable();
            $table->string('guardian_phone_no')->nullable();
            $table->text('present_address')->nullable();
            $table->text('permanent_address');
            $table->unsignedTinyInteger('sms_receive_no');
            $table->string('siblings')->nullable();
            $table->string('status', 1)->default('1');
            $table->string('student_code')->nullable();
            $table->unsignedInteger('admission_academic_year_id')->nullable();
            $table->string('lifecycle_status', 20)->default('ACTIVE');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });
        Schema::create('registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('regi_no');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('section_id');
            $table->unsignedInteger('academic_year_id');
            $table->integer('roll_no')->nullable();
            $table->string('shift')->nullable();
            $table->string('card_no')->nullable();
            $table->string('board_regi_no')->nullable();
            $table->string('house')->nullable();
            $table->string('entry_type', 20)->default('LEGACY');
            $table->string('status', 1)->default('1');
            $table->string('is_promoted', 1)->default('0');
            $table->unsignedInteger('old_registration_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });
        Schema::create('subjects', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->unsignedInteger('class_id');
            $table->integer('type');
            $table->string('status', 1)->default('1');
            $table->integer('order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });
        Schema::create('student_subjects', function (Blueprint $table) {
            $table->unsignedInteger('registration_id');
            $table->unsignedInteger('subject_id');
            $table->unsignedTinyInteger('subject_type');
        });

        DB::table('academic_years')->insert([
            ['id' => 1, 'title' => '2025-2026', 'start_date' => '2025-09-01', 'end_date' => '2026-06-30', 'status' => '1'],
            ['id' => 2, 'title' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'status' => '1'],
            ['id' => 3, 'title' => 'Archived', 'start_date' => '2024-09-01', 'end_date' => '2025-06-30', 'status' => '0'],
        ]);
        DB::table('i_classes')->insert([
            'id' => 92,
            'name' => 'Grade 9',
            'numeric_value' => 92,
            'order' => 9,
            'status' => '1',
        ]);
        DB::table('sections')->insert([
            'id' => 1,
            'name' => 'A',
            'class_id' => 92,
            'capacity' => 30,
            'status' => '1',
        ]);
        DB::table('subjects')->insert([
            'id' => 1,
            'name' => 'Core',
            'class_id' => 92,
            'type' => 1,
            'status' => '1',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ([
            'student_subjects',
            'subjects',
            'registrations',
            'students',
            'sections',
            'i_classes',
            'academic_years',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Cache::forget('app_settings');
        Auth::logout();

        parent::tearDown();
    }

    public function test_manual_registration_uses_the_selected_year_for_any_active_class()
    {
        $user = new User();
        $user->id = 7;
        $user->name = 'Registrar';
        Auth::login($user);

        $form = app(StudentController::class)->create();
        $this->assertSame([2, 1], array_keys($form->getData()['academic_years']->toArray()));
        $this->assertSame(1, $form->getData()['acYear']);
        $this->assertArrayHasKey(92, $form->getData()['classes']->toArray());

        $request = Request::create('/student', 'POST', [
            'name' => 'Manual Student',
            'gender' => 1,
            'religion' => 1,
            'nationality' => 'Bangladeshi',
            'permanent_address' => 'School address',
            'sms_receive_no' => 1,
            'class_id' => 92,
            'section_id' => 1,
            'academic_year' => 2,
            'shift' => 'Day',
            'card_no' => '',
            'roll_no' => '',
            'board_regi_no' => '',
            'house' => '',
            'core_subjects' => [1],
        ]);
        $request->setLaravelSession(app('session')->driver());

        $response = app(StudentController::class)->store($request);

        $this->assertSame(route('student.create'), $response->getTargetUrl());
        $this->assertSame(2, (int) DB::table('registrations')->value('academic_year_id'));
        $this->assertSame(92, (int) DB::table('registrations')->value('class_id'));
        $this->assertSame('LEGACY', DB::table('registrations')->value('entry_type'));
        $this->assertSame(2, (int) DB::table('students')->value('admission_academic_year_id'));
        $this->assertSame(1, DB::table('student_subjects')->count());

        Cache::forever('app_settings', ['academic_year' => 2]);

        $indexDefault = app(StudentController::class)->index(Request::create('/student', 'GET'));
        $this->assertCount(1, $indexDefault->getData()['students']);

        $indexFiltered = app(StudentController::class)->index(Request::create('/student', 'GET', ['class' => 92]));
        $this->assertCount(1, $indexFiltered->getData()['students']);
        $this->assertArrayHasKey(1, $indexFiltered->getData()['sections']->toArray());
    }
}
