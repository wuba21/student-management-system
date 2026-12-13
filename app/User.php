<?php

namespace App;

 use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\UserstampsTrait;
use App\Notifications\ResetPassword as ResetPasswordNotification;
use App\Notifications\VerifyEmail as VerifyEmailNotification;
use App\Permissions\HasPermissionsTrait;


class User extends Authenticatable implements MustVerifyEmailContract
{
     use Notifiable;
    use MustVerifyEmailTrait;
    use SoftDeletes;
    use UserstampsTrait;
    use HasPermissionsTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'username', 'email', 'phone_no', 'password', 'status', 'force_logout'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_last_used_counter',
        'failed_login_attempts',
        'login_failure_window_started_at',
        'locked_until',
    ];

    protected $casts = [
        'two_factor_recovery_codes' => 'array',
        'two_factor_last_used_counter' => 'integer',
        'two_factor_confirmed_at' => 'datetime',
        'login_failure_window_started_at' => 'datetime',
        'locked_until' => 'datetime',
    ];

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailNotification());
    }

    public function employee()
    {
        return $this->hasOne('App\Employee');
    }

    public function student()
    {
        return $this->hasOne('App\Student');
    }

    public function role()
    {
        return $this->hasOne('App\UserRole');
    }

    public function teacher()
    {
        return $this->hasOne('App\Employee');
    }

    public function parentStudents()
    {
        return $this->belongsToMany('App\Student', 'parent_student', 'parent_user_id', 'student_id')
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }
}
