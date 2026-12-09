<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\SettingsController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SmsGatewaySettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('sms_gateway_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->string('account_sid', 34);
            $table->text('auth_token');
            $table->string('from_number', 16);
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('sms_gateway_settings');

        parent::tearDown();
    }

    public function test_auth_token_is_encrypted_and_blank_updates_preserve_it()
    {
        $controller = new SettingsController();
        $token = str_repeat('a', 32);
        $accountSid = 'AC' . str_repeat('b', 32);

        $controller->smsGateway(Request::create('/settings/sms-gateway', 'POST', [
            'account_sid' => $accountSid,
            'auth_token' => $token,
            'from_number' => '+15551234567',
            'enabled' => '1',
        ]));

        $storedToken = DB::table('sms_gateway_settings')->value('auth_token');
        $this->assertNotSame($token, $storedToken);
        $this->assertSame($token, Crypt::decrypt($storedToken));

        $controller->smsGateway(Request::create('/settings/sms-gateway', 'POST', [
            'account_sid' => $accountSid,
            'auth_token' => '',
            'from_number' => '+15551234567',
        ]));

        $this->assertSame($storedToken, DB::table('sms_gateway_settings')->value('auth_token'));
        $this->assertSame(0, (int) DB::table('sms_gateway_settings')->value('enabled'));
    }
}
