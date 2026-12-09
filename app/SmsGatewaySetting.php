<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SmsGatewaySetting extends Model
{
    protected $table = 'sms_gateway_settings';

    protected $fillable = [
        'account_sid',
        'auth_token',
        'from_number',
        'enabled',
    ];
}
