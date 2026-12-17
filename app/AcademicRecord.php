<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AcademicRecord extends Model
{
    protected $fillable = [
        'registration_id',
        'academic_year_id',
        'grade_level',
        'final_result',
        'exam_id',
        'published_at',
        'recorded_by',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }
}
