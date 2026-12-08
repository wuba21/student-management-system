<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Traits\UserstampsTrait;


class AboutSlider extends Model
{
    use UserstampsTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['image','order'];
}
