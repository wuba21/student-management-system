<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\PublicController;
use App\Http\Helpers\AppHelper;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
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
}
