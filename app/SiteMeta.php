<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\SoftDeletes;


class SiteMeta extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['meta_key','meta_value'];
}
