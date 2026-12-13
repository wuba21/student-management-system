<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeeCategory extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_mandatory',
        'status',
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
    ];
}
