<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\AssignmentController;
use App\Http\Controllers\Backend\PublicController;
use App\Http\Helpers\AppHelper;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class StudentProfileAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        \DB::purge('sqlite');

        Schema::create('students', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->softDeletes();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('students');

        parent::tearDown();
    }

    public function test_unlinked_student_login_returns_to_dashboard_with_warning()
    {
        $user = new User();
        $user->id = 3;
        Auth::login($user);
        session(['user_role_id' => AppHelper::USER_STUDENT]);

        $response = (new PublicController())->studentProfile(
            Request::create('/st-profile', 'GET')
        );

        $this->assertSame(route('user.dashboard'), $response->getTargetUrl());
        $this->assertSame(
            'This Student login is not linked to a student record. Please contact a school administrator.',
            session('warning')
        );
    }

    public function test_unlinked_student_sees_student_homework_page_instead_of_staff_publish_page()
    {
        $user = new User();
        $user->id = 3;
        Auth::login($user);
        session(['user_role_id' => AppHelper::USER_STUDENT]);

        $response = (new AssignmentController())->index(Request::create('/assignments', 'GET'));

        $this->assertSame('backend.assignments.student_index', $response->getName());
        $this->assertNull($response->getData()['student']);
        $this->assertTrue($response->getData()['assignments']->isEmpty());
    }

    public function test_unlinked_student_cannot_open_staff_assignment_details()
    {
        $user = new User();
        $user->id = 3;
        Auth::login($user);
        session(['user_role_id' => AppHelper::USER_STUDENT]);

        try {
            (new AssignmentController())->show(1);
            $this->fail('Expected an unlinked student to be denied assignment details.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_unlinked_student_cannot_download_assignment_material()
    {
        $user = new User();
        $user->id = 3;
        Auth::login($user);
        session(['user_role_id' => AppHelper::USER_STUDENT]);

        try {
            (new AssignmentController())->download('assignment', 1);
            $this->fail('Expected an unlinked student to be denied assignment downloads.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }
}
