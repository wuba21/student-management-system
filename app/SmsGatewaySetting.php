<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SmsGatewaySetting extends Model
{
    protected $table = 'sms_gateway_settings';

    protected $fillable = [
        'provider',
        'account_sid',
        'auth_token',
        'from_number',
        'sender_id',
        'api_url',
        'enabled',
    ];
}
