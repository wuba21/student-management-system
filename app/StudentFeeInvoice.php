<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentFeeInvoice extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'invoice_no',
        'registration_id',
        'student_id',
        'academic_year_id',
        'class_id',
        'fee_category_id',
        'title',
        'subtotal',
        'discount_amount',
        'net_amount',
        'paid_amount',
        'status',
        'due_date',
        'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_date' => 'date',
    ];

    public function registration()
    {
        return $this->belongsTo('App\Registration', 'registration_id');
    }

    public function student()
    {
        return $this->belongsTo('App\Student', 'student_id');
    }

    public function academicYear()
    {
        return $this->belongsTo('App\AcademicYear', 'academic_year_id');
    }

    public function classInfo()
    {
        return $this->belongsTo('App\IClass', 'class_id');
    }

    public function category()
    {
        return $this->belongsTo('App\FeeCategory', 'fee_category_id');
    }

    public function payments()
    {
        return $this->hasMany('App\StudentFeePayment', 'invoice_id')->orderBy('paid_at', 'desc');
    }

    public function getBalanceAttribute(): float
    {
        return max(0, round((float) $this->net_amount - (float) $this->paid_amount, 2));
    }
}
