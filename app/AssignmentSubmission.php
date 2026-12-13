<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssignmentSubmission extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'assignment_id',
        'registration_id',
        'student_id',
        'notes',
        'attachment',
        'submitted_at',
        'marks_obtained',
        'feedback',
        'graded_by',
        'graded_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'graded_at' => 'datetime',
        'marks_obtained' => 'decimal:2',
    ];

    public function assignment()
    {
        return $this->belongsTo('App\Assignment', 'assignment_id');
    }

    public function registration()
    {
        return $this->belongsTo('App\Registration', 'registration_id');
    }

    public function student()
    {
        return $this->belongsTo('App\Student', 'student_id');
    }
}
