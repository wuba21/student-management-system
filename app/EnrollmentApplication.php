<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class EnrollmentApplication extends Model
{
    protected $fillable = [
        'student_id',
        'academic_year_id',
        'previous_academic_year_id',
        'previous_registration_id',
        'target_grade',
        'entry_type',
        'status',
        'name',
        'dob',
        'gender',
        'nationality',
        'email',
        'phone_no',
        'permanent_address',
        'ministry_exam_registration_no',
        'grade8_certificate_path',
        'previous_school',
        'certificate_issue_date',
        'transfer_document_path',
        'is_readmission_case',
        'readmission_reason',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function previousRegistration()
    {
        return $this->belongsTo(Registration::class, 'previous_registration_id');
    }
}
