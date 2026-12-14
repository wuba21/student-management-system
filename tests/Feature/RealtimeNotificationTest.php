<?php

namespace Tests\Feature;

use App\Notifications\UserActivity;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RealtimeNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('app_metas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('meta_key');
            $table->text('meta_value')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_user_activity_is_delivered_to_database_and_broadcast_channels()
    {
        $notification = new UserActivity('info', 'A system activity occurred.');

        $this->assertSame(['database', 'broadcast'], $notification->via(new User()));
    }

    public function test_only_the_notification_recipient_can_authorize_their_private_channel()
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test-app',
            'broadcasting.connections.reverb.options.host' => 'localhost',
            'broadcasting.connections.reverb.options.port' => 8080,
            'broadcasting.connections.reverb.options.scheme' => 'http',
            'broadcasting.connections.reverb.options.useTLS' => false,
        ]);

        $recipient = new User();
        $recipient->id = 41;
        $recipient->exists = true;

        $this->actingAs($recipient)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => 'private-App.User.41',
            ])
            ->assertOk();

        $this->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-App.User.42',
        ])->assertForbidden();
    }

    public function test_security_headers_allow_websocket_connections_for_reverb()
    {
        $response = $this->get('/login');

        $response->assertOk();
        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("connect-src 'self' ws: wss:", $csp);
    }
}
