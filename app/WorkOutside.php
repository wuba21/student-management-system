<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkOutside extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    public const STATUS_PENDING = 1;
    public const STATUS_APPROVED = 2;
    public const STATUS_REJECTED = 3;

    public const DUTY_TYPES = [
        'WOREDA_ZONE_MEETING' => 'Woreda / Zone Education Office Meeting (የወረዳ/ዞን ትምህርት ጽ/ቤት ስብሰባ)',
        'TRAINING_WORKSHOP' => 'Teacher Training / Workshop (ስልጠና / አውደ ጥናት)',
        'EXAM_INVIGILATION' => 'Regional / National Exam Duty (የፈተና ቁጥጥር ሥራ)',
        'FIELD_WORK' => 'Official Field Work / Outreach (የመስክ ሥራ)',
        'STUDENT_COMPETITION' => 'Student Sports / Academic Competition Escort (የተማሪዎች ውድድር)',
        'OTHER' => 'Other Official Duty Outside Campus (ሌላ የውጭ ሥራ)',
    ];

    protected $fillable = [
        'employee_id',
        'work_date',
        'end_date',
        'duty_type',
        'destination',
        'purpose',
        'document',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'work_date' => 'date',
        'end_date' => 'date',
        'approved_at' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo('App\Employee', 'employee_id')->withTrashed();
    }

    public function approver()
    {
        return $this->belongsTo('App\User', 'approved_by');
    }
}
