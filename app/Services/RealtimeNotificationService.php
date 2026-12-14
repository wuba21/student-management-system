<?php

namespace App\Services;

use App\Announcement;
use App\Employee;
use App\Http\Helpers\AppHelper;
use App\Notifications\UserActivity;
use App\Registration;
use App\Student;
use App\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

class RealtimeNotificationService
{
    /**
     * Send a database + broadcast notification to a deduplicated set of active users.
     */
    public function notifyUsers($users, string $type, string $message): int
    {
        $recipients = collect($users instanceof Collection ? $users : [$users])
            ->flatten()
            ->filter(function ($user) {
                return $user instanceof User
                    && $user->exists
                    && (string) $user->status === AppHelper::ACTIVE;
            })
            ->unique('id')
            ->values();

        if ($recipients->isEmpty()) {
            return 0;
        }

        try {
            Notification::send($recipients, new UserActivity($type, $message));
        } catch (\Throwable $exception) {
            Log::warning('Real-time notification dispatch failed.', [
                'type' => $type,
                'recipient_count' => $recipients->count(),
                'exception' => $exception->getMessage(),
            ]);

            return 0;
        }

        return $recipients->count();
    }

    /**
     * Notify all active administrator accounts.
     */
    public function notifyAdmins(string $type, string $message): int
    {
        if (!Schema::hasTable('users') || !Schema::hasTable('user_roles')) {
            return 0;
        }

        $admins = User::where('status', AppHelper::ACTIVE)
            ->whereHas('role', function ($query) {
                $query->where('role_id', AppHelper::USER_ADMIN);
            })
            ->get();

        return $this->notifyUsers($admins, $type, $message);
    }

    /**
     * Notify a student user and/or linked parent accounts.
     */
    public function notifyStudentAndParents(
        int $studentId,
        string $type,
        string $message,
        bool $includeStudent = true,
        bool $includeParents = true
    ): int {
        if (!Schema::hasTable('users') || !Schema::hasTable('students')) {
            return 0;
        }

        $canLoadParents = $includeParents && Schema::hasTable('parent_student');
        $query = Student::query();
        if ($canLoadParents) {
            $query->with(['parents' => function ($q) {
                $q->where('users.status', AppHelper::ACTIVE);
            }]);
        }

        $student = $query->find($studentId);
        if (!$student) {
            return 0;
        }

        $recipients = collect();

        if ($includeStudent && $student->user_id) {
            $studentUser = User::where('status', AppHelper::ACTIVE)->find($student->user_id);
            if ($studentUser) {
                $recipients->push($studentUser);
            }
        }

        if ($canLoadParents) {
            $recipients = $recipients->merge($student->parents);
        }

        return $this->notifyUsers($recipients, $type, $message);
    }

    /**
     * Notify active students (and optionally linked parents) enrolled in a class/section.
     */
    public function notifyClassAudience(
        int $academicYearId,
        int $classId,
        ?int $sectionId,
        string $type,
        string $message,
        bool $includeParents = false
    ): int {
        if (!Schema::hasTable('users') || !Schema::hasTable('registrations') || !Schema::hasTable('students')) {
            return 0;
        }

        $canLoadParents = $includeParents && Schema::hasTable('parent_student');
        $relations = $canLoadParents
            ? ['student.parents' => function ($query) {
                $query->where('users.status', AppHelper::ACTIVE);
            }]
            : ['student'];

        $registrations = Registration::with($relations)
            ->where('academic_year_id', $academicYearId)
            ->where('class_id', $classId)
            ->when($sectionId, function ($query) use ($sectionId) {
                $query->where('section_id', $sectionId);
            })
            ->where('status', AppHelper::ACTIVE)
            ->get();

        if ($registrations->isEmpty()) {
            return 0;
        }

        $studentUserIds = $registrations->pluck('student.user_id')->filter()->unique()->values();
        $recipients = $studentUserIds->isNotEmpty()
            ? User::where('status', AppHelper::ACTIVE)->whereIn('id', $studentUserIds)->get()
            : collect();

        if ($canLoadParents) {
            foreach ($registrations as $registration) {
                if ($registration->student) {
                    $recipients = $recipients->merge($registration->student->parents);
                }
            }
        }

        return $this->notifyUsers($recipients, $type, $message);
    }

    /**
     * Notify all active users targeted by an announcement audience.
     */
    public function notifyAnnouncementAudience(Announcement $announcement, ?int $excludeUserId = null): int
    {
        if (!Schema::hasTable('users')) {
            return 0;
        }

        $recipients = collect();
        $audience = $announcement->audience;

        if ($audience === 'ALL') {
            $recipients = User::where('status', AppHelper::ACTIVE)->get();
        } elseif ($audience === 'STUDENTS') {
            $recipients = $this->activeUsersByRole(AppHelper::USER_STUDENT);
        } elseif ($audience === 'PARENTS') {
            $recipients = $this->activeUsersByRole(AppHelper::USER_PARENTS);
        } elseif ($audience === 'TEACHERS') {
            $recipients = $this->activeUsersByRole(AppHelper::USER_TEACHER);
        } elseif ($audience === 'STAFF' && Schema::hasTable('employees')) {
            $employeeUserIds = Employee::where('status', AppHelper::ACTIVE)
                ->whereNotNull('user_id')
                ->pluck('user_id')
                ->filter()
                ->unique();
            $recipients = $employeeUserIds->isNotEmpty()
                ? User::where('status', AppHelper::ACTIVE)->whereIn('id', $employeeUserIds)->get()
                : collect();
        } elseif ($audience === 'CLASS' && $announcement->class_id && Schema::hasTable('registrations')) {
            $canLoadParents = Schema::hasTable('parent_student');
            $relations = $canLoadParents
                ? ['student.parents' => function ($query) {
                    $query->where('users.status', AppHelper::ACTIVE);
                }]
                : ['student'];

            $registrations = Registration::with($relations)
                ->where('class_id', $announcement->class_id)
                ->where('status', AppHelper::ACTIVE)
                ->get();

            $studentUserIds = $registrations->pluck('student.user_id')->filter()->unique()->values();
            if ($studentUserIds->isNotEmpty()) {
                $recipients = User::where('status', AppHelper::ACTIVE)->whereIn('id', $studentUserIds)->get();
            }
            if ($canLoadParents) {
                foreach ($registrations as $registration) {
                    if ($registration->student) {
                        $recipients = $recipients->merge($registration->student->parents);
                    }
                }
            }
        }

        if ($excludeUserId) {
            $recipients = $recipients->reject(function ($user) use ($excludeUserId) {
                return (int) $user->id === (int) $excludeUserId;
            });
        }

        return $this->notifyUsers($recipients, 'info', 'Notice: '.$announcement->title);
    }

    private function activeUsersByRole(int $roleId): Collection
    {
        if (!Schema::hasTable('user_roles')) {
            return collect();
        }

        return User::where('status', AppHelper::ACTIVE)
            ->whereHas('role', function ($query) use ($roleId) {
                $query->where('role_id', $roleId);
            })
            ->get();
    }
}
