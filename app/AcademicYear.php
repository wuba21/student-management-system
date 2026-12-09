<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicYear extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['title','start_date', 'end_date', 'status','is_open_for_admission'];

    public function previousYear()
    {
        return $this->belongsTo(self::class, 'previous_year_id');
    }

    public function nextYear()
    {
        return $this->hasOne(self::class, 'previous_year_id');
    }

}
