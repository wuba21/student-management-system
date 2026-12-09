<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\PublicController;
use App\Http\Helpers\AppHelper;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PublicStudentDataAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('students', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->softDeletes();
        });
        Schema::create('registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('student_id');
            $table->string('status', 1)->default('1');
            $table->softDeletes();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('students');

        parent::tearDown();
    }

    public function test_non_student_cannot_read_a_students_attendance()
    {
        DB::table('registrations')->insert([
            'id' => 10,
            'student_id' => 1,
            'status' => AppHelper::ACTIVE,
        ]);
        $this->loginAs(20, AppHelper::USER_TEACHER);

        $this->assertHttpStatus(403, function () {
            (new PublicController())->getStudentAttendance(
                Request::create('/public/get-student-attendance', 'GET', ['student_id' => 10])
            );
        });
    }

    public function test_student_cannot_read_another_students_attendance()
    {
        DB::table('students')->insert([
            'id' => 1,
            'user_id' => 20,
        ]);
        DB::table('registrations')->insert([
            'id' => 10,
            'student_id' => 2,
            'status' => AppHelper::ACTIVE,
        ]);
        $this->loginAs(20, AppHelper::USER_STUDENT);

        $this->assertHttpStatus(403, function () {
            (new PublicController())->getStudentAttendance(
                Request::create('/public/get-student-attendance', 'GET', ['student_id' => 10])
            );
        });
    }

    public function test_missing_student_registration_returns_not_found()
    {
        $this->loginAs(20, AppHelper::USER_STUDENT);

        $this->assertHttpStatus(404, function () {
            (new PublicController())->getStudentAttendance(
                Request::create('/public/get-student-attendance', 'GET', ['student_id' => 10])
            );
        });
    }

    private function loginAs($userId, $roleId)
    {
        $user = new User();
        $user->id = $userId;
        Auth::login($user);
        session(['user_role_id' => $roleId]);
    }

    private function assertHttpStatus($status, callable $callback)
    {
        try {
            $callback();
            $this->fail("Expected HTTP {$status}.");
        } catch (HttpException $exception) {
            $this->assertSame($status, $exception->getStatusCode());
        }
    }
}
