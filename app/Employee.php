<?php

namespace App;

use App\Http\Helpers\AppHelper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\UserstampsTrait;
use Illuminate\Support\Arr;

class Employee extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $casts = [
        'joining_date' => 'date',
        'leave_date' => 'date',
    ];


    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'role_id',
        'id_card',
        'name',
        'designation',
        'qualification',
        'dob',
        'gender',
        'religion',
        'email',
        'phone_no',
        'address',
        'joining_date',
        'leave_date',
        'photo',
        'signature',
        'shift',
        'duty_start',
        'duty_end',
        'status',
        'order'
    ];


    public function user()
    {
        return $this->belongsTo('App\User', 'user_id');
    }


    public function getGenderAttribute($value)
    {
        return Arr::get(AppHelper::GENDER, $value);
    }

    public function getShiftAttribute($value)
    {
        return Arr::get(AppHelper::EMP_SHIFTS, $value);
    }

    public function getDesignationAttribute($value)
    {
        return Arr::get(AppHelper::EMPLOYEE_DESIGNATION_TYPES, $value);
    }


    public function setJoiningDateAttribute($value)
    {
        $this->attributes['joining_date'] = $this->parseDateValue($value);
    }

    public function setLeaveDateAttribute($value)
    {
        if (strlen((string) $value)) {
            $this->attributes['leave_date'] = $this->parseDateValue($value);
        } else {
            $this->attributes['leave_date'] = null;
        }
    }

    public function setDutyStartAttribute($value)
    {
        if (strlen((string) $value)) {
            $this->attributes['duty_start'] = $this->parseTimeValue($value);
        } else {
            $this->attributes['duty_start'] = null;
        }
    }

    public function getDutyStartAttribute($value)
    {
        if(!strlen($value)){
            return null;
        }

        return Carbon::parse($value);

    }

    public function setDutyEndAttribute($value)
    {
        if (strlen((string) $value)) {
            $this->attributes['duty_end'] = $this->parseTimeValue($value);
        } else {
            $this->attributes['duty_end'] = null;
        }
    }

    protected function parseDateValue($value)
    {
        if ($value instanceof Carbon) {
            return $value->format('Y-m-d');
        }
        $trimmed = trim((string) $value);
        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y'] as $format) {
            try {
                return Carbon::createFromFormat('!' . $format, $trimmed)->format('Y-m-d');
            } catch (\Exception $e) {
                // try next format
            }
        }
        return Carbon::parse($trimmed)->format('Y-m-d');
    }

    protected function parseTimeValue($value)
    {
        if ($value instanceof Carbon) {
            return $value->format('H:i:s');
        }
        $trimmed = trim((string) $value);
        foreach (['h:i a', 'h:i A', 'H:i:s', 'H:i'] as $format) {
            try {
                return Carbon::createFromFormat('!' . $format, $trimmed)->format('H:i:s');
            } catch (\Exception $e) {
                // try next format
            }
        }
        return Carbon::parse($trimmed)->format('H:i:s');
    }

    public function getDutyEndAttribute($value)
    {
        if(!strlen($value)){
            return null;
        }
        return Carbon::parse($value);

    }


    public function getReligionAttribute($value)
    {
        return Arr::get(AppHelper::RELIGION, $value);
    }

    public function class()
    {
        return $this->hasMany('App\IClass', 'teacher_id');
    }

    public function section()
    {
        return $this->hasMany('App\Section', 'teacher_id');
    }

    public function role()
    {
        return $this->belongsTo('App\Role', 'role_id');
    }


    public function attendance()
    {

        return $this->hasMany('App\EmployeeAttendance', 'employee_id');
    }


}
