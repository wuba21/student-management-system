<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateSmsGatewaySettingsTable extends Migration
{
    public function up()
    {
        Schema::create('sms_gateway_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->string('account_sid', 34);
            $table->text('auth_token');
            $table->string('from_number', 16);
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('sms_gateway_settings');
    }
}
