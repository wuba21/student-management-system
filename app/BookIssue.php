<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookIssue extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'book_id',
        'borrower_type',
        'student_id',
        'employee_id',
        'quantity',
        'issue_date',
        'due_date',
        'return_date',
        'fine_amount',
        'status',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'issue_date' => 'date',
        'due_date' => 'date',
        'return_date' => 'date',
        'fine_amount' => 'decimal:2',
    ];

    public function book()
    {
        return $this->belongsTo('App\Book', 'book_id');
    }

    public function student()
    {
        return $this->belongsTo('App\Student', 'student_id');
    }

    public function employee()
    {
        return $this->belongsTo('App\Employee', 'employee_id');
    }
}
