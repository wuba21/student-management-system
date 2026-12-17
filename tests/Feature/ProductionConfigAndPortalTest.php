<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\TimetableController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Helpers\AppHelper;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ProductionConfigAndPortalTest extends TestCase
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
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('assignments', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->string('title');
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('student_fee_invoices', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('student_id');
            $table->decimal('balance', 12, 2)->default(0);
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

        $schema->create('parent_student', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('parent_user_id');
            $table->unsignedInteger('student_id');
            $table->string('relationship')->default('Parent');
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

        Cache::flush();
        view()->share('errors', new ViewErrorBag());
    }

    public function test_config_values_are_read_without_env_and_contact_us_uses_modern_mailer()
    {
        config([
            'app.timezone' => 'Africa/Addis_Ababa',
            'app.institute_category' => 'school',
            'app.house_list' => 'Blue Nile,Awash',
            'app.mail_receiver' => 'school@mettihighschool.com',
        ]);

        $this->assertSame('school', AppHelper::getInstituteCategory());
        $this->assertArrayHasKey('Blue Nile', AppHelper::getHouseList());

        Mail::shouldReceive('raw')
            ->once()
            ->with('Hello Tinishu Metti High School!', \Mockery::type('Closure'));

        $response = (new HomeController())->contactUs(Request::create('/contact-us', 'POST', [
            'name' => 'Abebe Kebede',
            'email' => 'abebe@example.test',
            'subject' => 'Admission Inquiry',
            'message' => 'Hello Tinishu Metti High School!',
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('success', $response->getData(true)['info']);
    }

    public function test_timetable_print_redirects_when_filters_missing_and_student_parent_dashboards_render_widgets()
    {
        DB::table('roles')->insert([
            ['id' => AppHelper::USER_STUDENT, 'name' => 'Student'],
            ['id' => AppHelper::USER_PARENTS, 'name' => 'Parents'],
        ]);
        DB::table('academic_years')->insert(['id' => 1, 'title' => '2019 E.C.', 'status' => '1']);
        DB::table('i_classes')->insert(['id' => 1, 'name' => 'Grade 9', 'status' => '1', 'order' => 1]);
        DB::table('sections')->insert(['id' => 1, 'name' => 'A', 'class_id' => 1, 'status' => '1']);

        $studentUser = User::create([
            'name' => 'Selamawit Student',
            'username' => 'selam-dash',
            'email' => 'selam@school.test',
            'password' => bcrypt('secret'),
            'status' => true,
        ]);
        DB::table('students')->insert(['id' => 1, 'user_id' => $studentUser->id, 'name' => 'Selamawit', 'status' => '1']);
        DB::table('registrations')->insert([
            'id' => 1,
            'regi_no' => '269001',
            'student_id' => 1,
            'class_id' => 1,
            'section_id' => 1,
            'academic_year_id' => 1,
            'status' => '1',
        ]);
        DB::table('assignments')->insert([
            'academic_year_id' => 1,
            'class_id' => 1,
            'title' => 'Math Quiz Prep',
            'status' => '1',
        ]);
        DB::table('student_fee_invoices')->insert(['student_id' => 1, 'balance' => 500]);
        DB::table('announcements')->insert([
            'title' => 'Semester Opening',
            'body' => 'Classes resume Monday.',
            'audience' => 'ALL',
            'status' => '1',
            'published_at' => now(),
        ]);

        Auth::login($studentUser);
        session(['user_role_id' => AppHelper::USER_STUDENT]);

        $printRedirect = app(TimetableController::class)->printView(Request::create('/timetable/print', 'GET'));
        $this->assertSame(route('timetable.index'), $printRedirect->getTargetUrl());

        $userController = app(UserController::class);
        $studentView = $userController->dashboard(Request::create('/dashboard', 'GET'));
        $studentHtml = $studentView->render();
        $this->assertStringContainsString('Grade 9', $studentHtml);
        $this->assertStringContainsString('ETB 500.00', $studentHtml);
        $this->assertStringContainsString('Semester Opening', $studentHtml);

        $parentUser = User::create([
            'name' => 'Tadesse Parent',
            'username' => 'tadesse-dash',
            'email' => 'tadesse@school.test',
            'password' => bcrypt('secret'),
            'status' => true,
        ]);
        DB::table('parent_student')->insert(['parent_user_id' => $parentUser->id, 'student_id' => 1]);

        Auth::login($parentUser);
        session(['user_role_id' => AppHelper::USER_PARENTS]);
        $parentView = $userController->dashboard(Request::create('/dashboard', 'GET'));
        $parentHtml = $parentView->render();
        $this->assertStringContainsString('Linked Student(s)', $parentHtml);
        $this->assertStringContainsString('Open Parent Portal', $parentHtml);
        $this->assertStringContainsString('ETB 500.00', $parentHtml);
    }
}
