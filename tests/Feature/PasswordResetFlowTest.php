<?php

namespace Tests\Feature;

use App\User;
use App\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PasswordResetFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('username');
            $table->string('email');
            $table->string('password');
            $table->rememberToken();
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->timestamp('login_failure_window_started_at')->nullable();
            $table->timestamp('locked_until')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('password_resets', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Cache::put('app_settings', []);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('password_resets');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_authenticated_user_must_complete_the_reset_form_before_returning_to_login()
    {
        DB::table('users')->insert([
            'name' => 'Test User',
            'username' => 'test-user',
            'email' => 'user@example.test',
            'password' => Hash::make('old-password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::findOrFail(1);
        Notification::fake();
        $this->assertSame(
            Password::RESET_LINK_SENT,
            Password::broker()->sendResetLink(['email' => $user->email])
        );
        Notification::assertSentTo($user, ResetPasswordNotification::class);
        $token = Notification::sent($user, ResetPasswordNotification::class)->first()->token;

        $this->actingAs($user)
            ->get(route('reset', ['token' => $token]))
            ->assertOk()
            ->assertSee('name="password"', false)
            ->assertSee('New Password');

        $this->assertGuest();

        $this->post(route('reset', ['token' => $token]), [
            'token' => $token,
            'email' => 'user@example.test',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Password successfully reset. Login now :)');

        $this->assertGuest();
        $this->assertTrue(Hash::check(
            'new-password',
            DB::table('users')->where('email', 'user@example.test')->value('password')
        ));
    }

    public function test_expired_reset_tokens_are_rejected_by_the_password_broker()
    {
        DB::table('users')->insert([
            'name' => 'Test User',
            'username' => 'test-user',
            'email' => 'user@example.test',
            'password' => Hash::make('old-password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::findOrFail(1);
        Notification::fake();
        Password::broker()->sendResetLink(['email' => $user->email]);
        $token = Notification::sent($user, ResetPasswordNotification::class)->first()->token;
        DB::table('password_resets')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        $this->post(route('reset', ['token' => $token]), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('forgot'))
            ->assertSessionHas(
                'error',
                'This password reset link is invalid or expired. Please request a new reset email and use the latest link.'
            );

        $this->assertTrue(Hash::check(
            'old-password',
            DB::table('users')->where('email', $user->email)->value('password')
        ));
    }

    public function test_successful_password_reset_clears_account_lockout()
    {
        DB::table('users')->insert([
            'name' => 'Locked User',
            'username' => 'locked-user',
            'email' => 'locked@example.test',
            'password' => Hash::make('old-password'),
            'failed_login_attempts' => 0,
            'login_failure_window_started_at' => null,
            'locked_until' => now()->addMinutes(15),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::findOrFail(1);
        Notification::fake();
        $this->assertSame(
            Password::RESET_LINK_SENT,
            Password::broker()->sendResetLink(['email' => $user->email])
        );
        $token = Notification::sent($user, ResetPasswordNotification::class)->first()->token;

        $this->post(route('reset', ['token' => $token]), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'failed_login_attempts' => 0,
            'login_failure_window_started_at' => null,
            'locked_until' => null,
        ]);
    }
}
