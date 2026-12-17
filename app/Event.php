<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\UserstampsTrait;

class Event extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $casts = [
        'event_time' => 'datetime',
    ];


    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'event_time',
        'title',
        'description',
        'cover_photo',
        'cover_video',
        'tags',
        'slider_1',
        'slider_2',
        'slider_3',
        'slug',
    ];
}
