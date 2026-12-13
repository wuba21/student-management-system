<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assignment extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'academic_year_id',
        'class_id',
        'section_id',
        'subject_id',
        'teacher_id',
        'created_by_user_id',
        'title',
        'description',
        'attachment',
        'due_date',
        'max_marks',
        'status',
    ];

    protected $casts = [
        'due_date' => 'date',
        'max_marks' => 'decimal:2',
    ];

    public function academicYear()
    {
        return $this->belongsTo('App\AcademicYear', 'academic_year_id');
    }

    public function classInfo()
    {
        return $this->belongsTo('App\IClass', 'class_id');
    }

    public function section()
    {
        return $this->belongsTo('App\Section', 'section_id');
    }

    public function subject()
    {
        return $this->belongsTo('App\Subject', 'subject_id');
    }

    public function teacher()
    {
        return $this->belongsTo('App\Employee', 'teacher_id');
    }

    public function submissions()
    {
        return $this->hasMany('App\AssignmentSubmission', 'assignment_id');
    }
}
