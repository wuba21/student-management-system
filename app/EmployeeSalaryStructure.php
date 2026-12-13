<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeSalaryStructure extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'employee_id',
        'basic_salary',
        'housing_allowance',
        'transport_allowance',
        'position_allowance',
        'employee_pension_rate',
        'employer_pension_rate',
        'bank_name',
        'bank_account',
        'status',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'housing_allowance' => 'decimal:2',
        'transport_allowance' => 'decimal:2',
        'position_allowance' => 'decimal:2',
        'employee_pension_rate' => 'decimal:2',
        'employer_pension_rate' => 'decimal:2',
    ];

    public function employee()
    {
        return $this->belongsTo('App\Employee', 'employee_id');
    }
}
