<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransferClearance extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'clearance_no',
        'registration_id',
        'student_id',
        'academic_year_id',
        'clearance_type',
        'fee_cleared',
        'library_cleared',
        'reason',
        'destination_school',
        'issued_date',
        'issued_by',
        'status',
    ];

    protected $casts = [
        'fee_cleared' => 'boolean',
        'library_cleared' => 'boolean',
        'issued_date' => 'date',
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

    public function issuer()
    {
        return $this->belongsTo('App\User', 'issued_by');
    }
}
