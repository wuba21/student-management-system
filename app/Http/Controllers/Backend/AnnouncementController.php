<?php

namespace App\Http\Controllers\Backend;

use App\AcademicYear;
use App\Announcement;
use App\Employee;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\IClass;
use App\Registration;
use App\Services\AuditLogger;
use App\Services\RealtimeNotificationService;
use App\Services\SmsNotificationService;
use App\Student;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public const AUDIENCES = [
        'ALL' => 'Everyone (Staff, Teachers, Students, Parents)',
        'STUDENTS' => 'All Students',
        'PARENTS' => 'All Parents / Guardians',
        'TEACHERS' => 'All Teachers',
        'STAFF' => 'All Staff & Employees',
        'CLASS' => 'Specific Grade / Class',
    ];

    public function index()
    {
        $announcements = Announcement::with(['classInfo', 'publisher'])
            ->orderBy('published_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20);
        $classes = IClass::where('status', AppHelper::ACTIVE)->orderBy('order')->pluck('name', 'id');
        $audiences = self::AUDIENCES;

        return view('backend.announcements.index', compact('announcements', 'classes', 'audiences'));
    }

    public function store(Request $request, AuditLogger $auditLogger, SmsNotificationService $smsService)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'body' => 'required|string|max:4000',
            'audience' => 'required|in:ALL,STUDENTS,PARENTS,TEACHERS,STAFF,CLASS',
            'class_id' => 'required_if:audience,CLASS|nullable|integer|exists:i_classes,id',
            'expires_at' => 'nullable|date',
            'send_sms' => 'nullable|boolean',
        ]);

        $academicYearId = AppHelper::getAcademicYear() ?: null;
        $smsCount = 0;

        $announcement = Announcement::create([
            'academic_year_id' => $academicYearId,
            'title' => $data['title'],
            'body' => $data['body'],
            'audience' => $data['audience'],
            'class_id' => $data['audience'] === 'CLASS' ? $data['class_id'] : null,
            'send_sms' => $request->boolean('send_sms'),
            'sms_sent_count' => 0,
            'published_by' => auth()->id(),
            'published_at' => now(),
            'expires_at' => $data['expires_at'] ?? null,
            'status' => AppHelper::ACTIVE,
        ]);

        if ($request->boolean('send_sms') && $smsService->isConfigured()) {
            $phones = $this->resolveAudiencePhones($announcement);
            $fallbackSms = $announcement->title.': '.mb_substr(strip_tags($announcement->body), 0, 260);
            $smsBody = app(\App\Services\NotificationTemplateService::class)->render('announcement_alert', [
                'title' => $announcement->title,
                'body' => mb_substr(strip_tags($announcement->body), 0, 260),
            ], $fallbackSms);
            if ($smsBody !== null) {
                foreach ($phones as $phone) {
                    $result = $smsService->send($phone, $smsBody);
                    if (!empty($result['sent'])) {
                        $smsCount++;
                    }
                }
                $announcement->sms_sent_count = $smsCount;
                $announcement->save();
            }
        }

        $auditLogger->record('announcement.published', $announcement, ['sms_sent' => $smsCount]);
        app(RealtimeNotificationService::class)->notifyAnnouncementAudience($announcement, auth()->id());

        return redirect()->route('announcements.index')
            ->with('success', 'Announcement published'.($smsCount ? " and {$smsCount} SMS sent." : '.'));
    }

    public function feed()
    {
        $user = auth()->user();
        $roleId = (int) session('user_role_id', 0);

        $allowedAudiences = ['ALL'];
        $classIds = [];

        if ($roleId === AppHelper::USER_STUDENT && $user->student) {
            $allowedAudiences[] = 'STUDENTS';
            $allowedAudiences[] = 'CLASS';
            $classIds = Registration::where('student_id', $user->student->id)
                ->where('status', AppHelper::ACTIVE)
                ->pluck('class_id')
                ->all();
        } elseif ($roleId === AppHelper::USER_PARENTS) {
            $allowedAudiences[] = 'PARENTS';
            $allowedAudiences[] = 'CLASS';
            $studentIds = $user->parentStudents()->pluck('students.id');
            $classIds = Registration::whereIn('student_id', $studentIds)
                ->where('status', AppHelper::ACTIVE)
                ->pluck('class_id')
                ->all();
        } elseif ($roleId === AppHelper::USER_TEACHER) {
            $allowedAudiences[] = 'TEACHERS';
            $allowedAudiences[] = 'STAFF';
        } else {
            $allowedAudiences = array_keys(self::AUDIENCES);
        }

        $announcements = Announcement::with(['classInfo', 'publisher'])
            ->where('status', AppHelper::ACTIVE)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', now()->toDateString());
            })
            ->where(function ($q) use ($allowedAudiences, $classIds, $roleId) {
                if ($roleId === AppHelper::USER_ADMIN) {
                    return;
                }
                $q->whereIn('audience', array_diff($allowedAudiences, ['CLASS']));
                if (!empty($classIds)) {
                    $q->orWhere(function ($cq) use ($classIds) {
                        $cq->where('audience', 'CLASS')->whereIn('class_id', $classIds);
                    });
                }
            })
            ->orderBy('published_at', 'desc')
            ->paginate(20);

        return view('backend.announcements.feed', compact('announcements'));
    }

    public function destroy($id, AuditLogger $auditLogger)
    {
        $announcement = Announcement::findOrFail($id);
        $announcement->delete();
        $auditLogger->record('announcement.deleted', $announcement);

        return redirect()->route('announcements.index')->with('success', 'Announcement deleted.');
    }

    private function resolveAudiencePhones(Announcement $announcement): array
    {
        $phones = [];
        if (in_array($announcement->audience, ['ALL', 'STUDENTS', 'PARENTS'], true)) {
            $students = Student::where('status', AppHelper::ACTIVE)
                ->get(['phone_no', 'father_phone_no', 'mother_phone_no', 'guardian_phone_no']);
            foreach ($students as $student) {
                if ($announcement->audience === 'STUDENTS' && $student->phone_no) {
                    $phones[] = $student->phone_no;
                }
                if (in_array($announcement->audience, ['ALL', 'PARENTS'], true)) {
                    $phones[] = $student->guardian_phone_no ?: $student->father_phone_no ?: $student->mother_phone_no;
                }
            }
        }

        if ($announcement->audience === 'CLASS' && $announcement->class_id) {
            $regs = Registration::with('student')
                ->where('class_id', $announcement->class_id)
                ->where('status', AppHelper::ACTIVE)
                ->get();
            foreach ($regs as $reg) {
                if ($reg->student) {
                    $phones[] = $reg->student->guardian_phone_no ?: $reg->student->father_phone_no ?: $reg->student->phone_no;
                }
            }
        }

        if (in_array($announcement->audience, ['ALL', 'TEACHERS', 'STAFF'], true)) {
            $empQuery = Employee::where('status', AppHelper::ACTIVE);
            if ($announcement->audience === 'TEACHERS') {
                $empQuery->where('role_id', AppHelper::EMP_TEACHER);
            }
            foreach ($empQuery->pluck('phone_no') as $phone) {
                $phones[] = $phone;
            }
        }

        return array_values(array_unique(array_filter($phones)));
    }
}
