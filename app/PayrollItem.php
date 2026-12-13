<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PayrollItem extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'payroll_run_id',
        'employee_id',
        'basic_salary',
        'total_allowances',
        'gross_pay',
        'income_tax',
        'pension_deduction',
        'other_deductions',
        'net_pay',
        'payment_status',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'total_allowances' => 'decimal:2',
        'gross_pay' => 'decimal:2',
        'income_tax' => 'decimal:2',
        'pension_deduction' => 'decimal:2',
        'other_deductions' => 'decimal:2',
        'net_pay' => 'decimal:2',
        'paid_at' => 'date',
    ];

    public function payrollRun()
    {
        return $this->belongsTo('App\PayrollRun', 'payroll_run_id');
    }

    public function employee()
    {
        return $this->belongsTo('App\Employee', 'employee_id');
    }
}
