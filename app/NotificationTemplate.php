<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NotificationTemplate extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'template_key',
        'name',
        'channel',
        'email_subject',
        'body_en',
        'body_am',
        'preferred_language',
        'available_variables',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
