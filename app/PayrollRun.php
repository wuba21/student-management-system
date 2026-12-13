<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PayrollRun extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'academic_year_id',
        'payroll_month',
        'payroll_year',
        'title',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany('App\PayrollItem', 'payroll_run_id');
    }

    public function academicYear()
    {
        return $this->belongsTo('App\AcademicYear', 'academic_year_id');
    }

    public function approver()
    {
        return $this->belongsTo('App\User', 'approved_by');
    }
}
