<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeeStructure extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'academic_year_id',
        'class_id',
        'fee_category_id',
        'amount',
        'frequency',
        'due_date',
        'description',
        'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
    ];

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
}
