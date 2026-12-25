<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use App\Http\Helpers\AppHelper;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\UserstampsTrait;
use Illuminate\Support\Arr;

class EmployeeAttendance extends Model
{
    use SoftDeletes;
    use UserstampsTrait;


    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'employee_id',
        'attendance_date',
        'in_time',
        'out_time',
        'working_hour',
        'status',
        'present'
    ];

    protected $casts = [
        'in_time' => 'datetime',
        'out_time' => 'datetime',
    ];


    public function employee()
    {
        return $this->belongsTo('App\Employee', 'employee_id');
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

    public function scopeEmployee($query, $employee)
    {
        if($employee){
            return $query->where('employee_id', $employee);
        }

        return $query;
    }

    public function scopeCountOrGet($query, $isCount)
    {
        if($isCount){
            return $query->count();
        }

        return $query->get();
    }

}
