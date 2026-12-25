<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use App\Http\Helpers\AppHelper;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\UserstampsTrait;
use Illuminate\Support\Arr;

class StudentAttendance extends Model
{
    use SoftDeletes;
    use UserstampsTrait;


    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'academic_year_id',
        'class_id',
        'registration_id',
        'attendance_date',
        'in_time',
        'out_time',
        'staying_hour',
        'status',
        'present'
    ];


    protected $casts = [
        'in_time' => 'datetime',
        'out_time' => 'datetime',
    ];


    public function student()
    {
        return $this->belongsTo('App\Registration', 'registration_id');
    }

    public function setAttendanceDateAttribute($value)
    {
        $trimmed = trim((string) $value);
        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y'] as $format) {
            try {
                $this->attributes['attendance_date'] = Carbon::createFromFormat('!' . $format, $trimmed)->format('Y-m-d');
                return;
            } catch (\Exception $e) {
                // try next format
            }
        }
        $this->attributes['attendance_date'] = Carbon::parse($trimmed)->format('Y-m-d');
    }

    public function getAttendanceDateAttribute($value)
    {
        return Carbon::parse($value)->format('d/m/Y');

    }

    public function getPresentAttribute($value)
    {
        return Arr::get(AppHelper::ATTENDANCE_TYPE, $value);
    }
}
