<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicCalendarEvent extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    public const CATEGORIES = [
        'PUBLIC_HOLIDAY' => 'Public / Religious Holiday (ብሔራዊ በዓል)',
        'SEMESTER' => 'Semester Milestone (የሴሚስተር መጀመሪያ/መጨረሻ)',
        'EXAM' => 'Exam Period (የፈተና ጊዜ)',
        'BREAK' => 'Semester / Mid-Year Break (ዕረፍት)',
        'SCHOOL_EVENT' => 'School Event / Meeting (የት/ቤት ዝግጅት)',
    ];

    protected $fillable = [
        'academic_year_id',
        'title',
        'title_am',
        'event_date',
        'end_date',
        'category',
        'is_holiday',
        'is_ethiopian_holiday',
        'description',
        'status',
    ];

    protected $casts = [
        'event_date' => 'date',
        'end_date' => 'date',
        'is_holiday' => 'boolean',
        'is_ethiopian_holiday' => 'boolean',
    ];

    public function academicYear()
    {
        return $this->belongsTo('App\AcademicYear', 'academic_year_id');
    }
}
