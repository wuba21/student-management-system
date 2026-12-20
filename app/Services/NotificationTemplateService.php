<?php

namespace App\Services;

use App\Http\Helpers\AppHelper;
use App\NotificationTemplate;
use Illuminate\Support\Facades\Schema;

class NotificationTemplateService
{
    public const DEFAULTS = [
        'student_absent' => [
            'name' => 'Student Absence Alert (የተማሪ መቅረት ማሳወቂያ)',
            'channel' => 'SMS',
            'email_subject' => 'Attendance Alert for {student_name}',
            'body_en' => 'Attendance Alert ({school_name}): {student_name} ({regi_no}) was marked absent on {date}.',
            'body_am' => 'የመገኘት ማሳወቂያ ({school_name}): ተማሪ {student_name} ({regi_no}) በ {date} ከትምህርት ገበታ ቀርቷል/ቀርታለች።',
            'preferred_language' => 'en',
            'available_variables' => '{school_name}, {student_name}, {regi_no}, {class_name}, {date}',
        ],
        'fee_payment_receipt' => [
            'name' => 'Fee Payment Receipt (የክፍያ ደረሰኝ ማሳወቂያ)',
            'channel' => 'SMS',
            'email_subject' => 'Payment Received - Receipt {receipt_no}',
            'body_en' => 'Payment received ({school_name}): ETB {amount} for {invoice_title} (Receipt {receipt_no}).',
            'body_am' => 'የክፍያ ማረጋገጫ ({school_name}): ለ{invoice_title} የ ETB {amount} ክፍያ ተፈጽሟል (ደረሰኝ {receipt_no})።',
            'preferred_language' => 'en',
            'available_variables' => '{school_name}, {student_name}, {amount}, {invoice_title}, {receipt_no}, {payment_method}',
        ],
        'fee_due_reminder' => [
            'name' => 'Overdue Fee Reminder (ያልተከፈለ ክፍያ ማስታወሻ)',
            'channel' => 'SMS',
            'email_subject' => 'Fee Reminder: {invoice_title}',
            'body_en' => 'Fee Reminder ({school_name}): {student_name} has ETB {balance} remaining on {invoice_title} due {due_date}.',
            'body_am' => 'የክፍያ ማስታወሻ ({school_name}): የተማሪ {student_name} ቀሪ ክፍያ ETB {balance} ({invoice_title}) እስከ {due_date} እንዲከፈል እናሳውቃለን።',
            'preferred_language' => 'en',
            'available_variables' => '{school_name}, {student_name}, {invoice_title}, {balance}, {due_date}',
        ],
        'exam_result_published' => [
            'name' => 'Exam Result Published (የፈተና ውጤት መውጣት)',
            'channel' => 'SMS',
            'email_subject' => 'Results Published: {exam_name}',
            'body_en' => '{school_name}: Results for {exam_name} ({class_name}) are now published. Log in to view your marksheet.',
            'body_am' => '{school_name}: የ{exam_name} ({class_name}) ውጤት ይፋ ሆኗል። ወደ ፖርታል በመግባት ውጤትዎን ይመልከቱ።',
            'preferred_language' => 'en',
            'available_variables' => '{school_name}, {exam_name}, {class_name}, {academic_year}',
        ],
        'announcement_alert' => [
            'name' => 'School Announcement SMS (የት/ቤት ማስታወቂያ)',
            'channel' => 'BOTH',
            'email_subject' => '{title}',
            'body_en' => '{title}: {body}',
            'body_am' => '{title}: {body}',
            'preferred_language' => 'en',
            'available_variables' => '{school_name}, {title}, {body}',
        ],
        'payroll_paid' => [
            'name' => 'Staff Payroll Paid (የደመወዝ ክፍያ ማሳወቂያ)',
            'channel' => 'BOTH',
            'email_subject' => 'Payroll Paid: {payroll_title}',
            'body_en' => '{school_name}: Salary ETB {net_pay} for {payroll_title} has been marked PAID on {paid_date}.',
            'body_am' => '{school_name}: ለ{payroll_title} የወሩ ደመወዝ ETB {net_pay} በ {paid_date} ተከፍሏል።',
            'preferred_language' => 'en',
            'available_variables' => '{school_name}, {employee_name}, {payroll_title}, {net_pay}, {paid_date}',
        ],
    ];

    public function ensureDefaultsExist(): void
    {
        if (!Schema::hasTable('notification_templates')) {
            return;
        }

        foreach (self::DEFAULTS as $key => $defaults) {
            $existing = NotificationTemplate::withTrashed()->where('template_key', $key)->first();
            if ($existing) {
                continue;
            }

            NotificationTemplate::create([
                'template_key' => $key,
                'name' => $defaults['name'],
                'channel' => $defaults['channel'],
                'email_subject' => $defaults['email_subject'],
                'body_en' => $defaults['body_en'],
                'body_am' => $defaults['body_am'],
                'preferred_language' => $defaults['preferred_language'],
                'available_variables' => $defaults['available_variables'],
                'is_active' => true,
            ]);
        }
    }

    public function render(string $templateKey, array $variables, ?string $fallbackMessage = null): ?string
    {
        $institute = Schema::hasTable('app_metas')
            ? (AppHelper::getAppSettings('institute_settings') ?? [])
            : [];
        $variables['school_name'] = $variables['school_name'] ?? ($institute['name'] ?? config('app.name', 'TINISHU METTI HIGH SCHOOL'));

        if (!Schema::hasTable('notification_templates')) {
            if ($fallbackMessage !== null) {
                return $this->interpolate($fallbackMessage, $variables);
            }
            $def = self::DEFAULTS[$templateKey] ?? null;
            return $def ? $this->interpolate($def['body_en'], $variables) : null;
        }

        $template = NotificationTemplate::where('template_key', $templateKey)->first();
        if (!$template) {
            if ($fallbackMessage !== null) {
                return $this->interpolate($fallbackMessage, $variables);
            }
            $def = self::DEFAULTS[$templateKey] ?? null;
            return $def ? $this->interpolate($def['body_en'], $variables) : null;
        }

        if (!$template->is_active) {
            return null;
        }

        $lang = $template->preferred_language ?: 'en';
        if ($lang === 'both' && trim((string) $template->body_am) !== '') {
            $raw = $template->body_en . ' / ' . $template->body_am;
        } elseif ($lang === 'am' && trim((string) $template->body_am) !== '') {
            $raw = $template->body_am;
        } else {
            $raw = $template->body_en;
        }

        return $this->interpolate($raw, $variables);
    }

    public function interpolate(string $templateText, array $variables): string
    {
        $replacements = [];
        foreach ($variables as $key => $value) {
            $replacements['{' . $key . '}'] = (string) $value;
        }

        return strtr($templateText, $replacements);
    }
}
