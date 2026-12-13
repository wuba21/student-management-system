<?php

namespace Tests\Feature;

use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class PasswordResetMailFailureTest extends TestCase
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
            $table->timestamps();
            $table->softDeletes();
        });

        Cache::put('app_settings', []);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_mail_transport_failure_returns_an_actionable_message_instead_of_an_error_page()
    {
        DB::table('users')->insert([
            'name' => 'Test User',
            'username' => 'test-user',
            'email' => 'user@example.test',
            'password' => Hash::make('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $captcha = 'valid-captcha';
        $captchaKey = Hash::make($captcha);
        Cache::put('captcha_' . md5($captchaKey), Hash::make($captcha));
        $this->withSession([
            'captcha' => [
                'key' => $captchaKey,
                'sensitive' => false,
                'encrypt' => false,
            ],
        ]);

        $broker = \Mockery::mock(PasswordBroker::class);
        $broker->shouldReceive('sendResetLink')
            ->once()
            ->with(['email' => 'user@example.test'])
            ->andThrow(new TransportException('SMTP authentication required'));
        Password::shouldReceive('broker')->once()->andReturn($broker);
        Log::shouldReceive('error')
            ->once()
            ->with('Password reset email delivery failed.', \Mockery::on(function ($context) {
                return isset($context['exception'])
                    && $context['exception'] instanceof TransportException;
            }));

        $this->post(route('forgot'), [
            'email' => 'user@example.test',
            'captcha' => $captcha,
        ])->assertRedirect(route('forgot'))
            ->assertSessionHas(
                'error',
                'The reset email could not be sent. Please contact the school administrator to check email delivery settings.'
            );
    }
}
