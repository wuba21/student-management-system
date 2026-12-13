<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'academic_year_id',
        'title',
        'body',
        'audience',
        'class_id',
        'send_sms',
        'sms_sent_count',
        'published_by',
        'published_at',
        'expires_at',
        'status',
    ];

    protected $casts = [
        'send_sms' => 'boolean',
        'published_at' => 'datetime',
        'expires_at' => 'date',
    ];

    public function classInfo()
    {
        return $this->belongsTo('App\IClass', 'class_id');
    }

    public function publisher()
    {
        return $this->belongsTo('App\User', 'published_by');
    }
}
