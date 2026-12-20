<?php

namespace App\Services;

use App\StudentFeeInvoice;
use Illuminate\Support\Facades\Schema;

class FeeReminderService
{
    /**
     * @var NotificationTemplateService
     */
    protected $templates;

    /**
     * @var RealtimeNotificationService
     */
    protected $realtime;

    /**
     * @var SmsNotificationService
     */
    protected $sms;

    public function __construct(
        NotificationTemplateService $templates,
        RealtimeNotificationService $realtime,
        SmsNotificationService $sms
    ) {
        $this->templates = $templates;
        $this->realtime = $realtime;
        $this->sms = $sms;
    }

    /**
     * Send bilingual realtime and optional SMS reminders for unpaid/partial fee invoices.
     *
     * @return array{invoices:int,realtime_sent:int,sms_sent:int}
     */
    public function sendReminders(
        ?int $academicYearId = null,
        ?int $classId = null,
        bool $sendSms = false,
        bool $onlyOverdue = false
    ): array {
        if (!Schema::hasTable('student_fee_invoices')) {
            return ['invoices' => 0, 'realtime_sent' => 0, 'sms_sent' => 0];
        }

        $today = now()->toDateString();

        $invoices = StudentFeeInvoice::with('student')
            ->whereIn('status', ['UNPAID', 'PARTIAL'])
            ->when($academicYearId, function ($query) use ($academicYearId) {
                $query->where('academic_year_id', $academicYearId);
            })
            ->when($classId, function ($query) use ($classId) {
                $query->where('class_id', $classId);
            })
            ->when($onlyOverdue, function ($query) use ($today) {
                $query->whereNotNull('due_date')->whereDate('due_date', '<=', $today);
            })
            ->get();

        $realtimeSent = 0;
        $smsSent = 0;
        $smsReady = $sendSms && $this->sms->isConfigured();

        foreach ($invoices as $invoice) {
            $balanceValue = number_format(max(0, (float) $invoice->net_amount - (float) $invoice->paid_amount), 2);
            $balanceLabel = 'ETB '.$balanceValue;
            $dueDateLabel = $invoice->due_date ? $invoice->due_date->format('Y-m-d') : 'Immediate';
            $studentName = optional($invoice->student)->name ?: 'Student';
            $fallbackMsg = "Fee reminder for {$studentName}: {$invoice->title} has remaining balance {$balanceLabel} (Due: {$dueDateLabel}).";

            $message = $this->templates->render('fee_due_reminder', [
                'student_name' => $studentName,
                'invoice_title' => $invoice->title,
                'balance' => $balanceLabel,
                'due_date' => $dueDateLabel,
            ], $fallbackMsg) ?: $fallbackMsg;

            if ($invoice->student_id) {
                $this->realtime->notifyStudentAndParents((int) $invoice->student_id, 'warning', $message);
                $realtimeSent++;
            }

            if ($smsReady && $invoice->student) {
                $phone = $invoice->student->guardian_phone_no
                    ?: $invoice->student->father_phone_no
                    ?: $invoice->student->mother_phone_no
                    ?: $invoice->student->phone_no;
                if ($phone) {
                    $this->sms->send($phone, $message);
                    $smsSent++;
                }
            }
        }

        return [
            'invoices' => $invoices->count(),
            'realtime_sent' => $realtimeSent,
            'sms_sent' => $smsSent,
        ];
    }
}
