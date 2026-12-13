<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\UserstampsTrait;
use App\Http\Helpers\AppHelper;
use Illuminate\Support\Arr;


class Student extends Model
{
    use SoftDeletes;
    use UserstampsTrait;


    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'name',
        'nick_name',
        'dob',
        'gender',
        'religion',
        'blood_group',
        'nationality',
        'photo',
        'email',
        'phone_no',
        'extra_activity',
        'note',
        'father_name',
        'father_phone_no',
        'mother_name',
        'mother_phone_no',
        'guardian',
        'guardian_phone_no',
        'present_address',
        'permanent_address',
        'sms_receive_no',
        'siblings',
        'status',
    ];

    public function registration()
    {
        return $this->hasMany('App\Registration', 'student_id');
    }

    public function academicYearOfAdmission()
    {
        return $this->belongsTo('App\AcademicYear', 'admission_academic_year_id');
    }

    public function parents()
    {
        return $this->belongsToMany('App\User', 'parent_student', 'student_id', 'parent_user_id')
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }

    public function feeInvoices()
    {
        return $this->hasMany('App\StudentFeeInvoice', 'student_id');
    }

    public function bookIssues()
    {
        return $this->hasMany('App\BookIssue', 'student_id');
    }
    public function getGenderAttribute($value)
    {
        return Arr::get(AppHelper::GENDER, $value);
    }

    public function getReligionAttribute($value)
    {
        return Arr::get(AppHelper::RELIGION, $value);
    }

    public function getBloodGroupAttribute($value)
    {
        if($value) {
            return Arr::get(AppHelper::BLOOD_GROUP, $value);
        }
        return "";
    }
}
