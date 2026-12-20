<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\NotificationTemplate;
use App\Services\AuditLogger;
use App\Services\NotificationTemplateService;
use App\Services\SmsNotificationService;
use App\SmsGatewaySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class NotificationTemplateController extends Controller
{
    public function index(NotificationTemplateService $service, SmsNotificationService $smsService)
    {
        $service->ensureDefaultsExist();
        $templates = NotificationTemplate::orderBy('id')->get();

        $institute = Schema::hasTable('app_metas')
            ? (AppHelper::getAppSettings('institute_settings') ?? [])
            : [];
        $schoolName = $institute['name'] ?? config('app.name', 'TINISHU METTI HIGH SCHOOL');

        $smsConfigured = false;
        $smsProviderLabel = 'Not Configured';
        if (Schema::hasTable('sms_gateway_settings')) {
            $smsConfigured = $smsService->isConfigured();
            $gatewayRow = SmsGatewaySetting::find(1);
            if ($gatewayRow && !empty($gatewayRow->provider)) {
                $smsProviderLabel = SmsNotificationService::PROVIDERS[strtolower((string) $gatewayRow->provider)] ?? strtoupper((string) $gatewayRow->provider);
            }
        }

        return view('backend.settings.notification_templates', [
            'templates' => $templates,
            'smsConfigured' => $smsConfigured,
            'smsProviderLabel' => $smsProviderLabel,
            'schoolName' => $schoolName,
            'sampleVariables' => [
                'school_name' => $schoolName,
                'student_name' => 'Selamawit Tadesse',
                'regi_no' => '269001',
                'class_name' => 'Grade 9',
                'date' => '20/12/2026',
                'amount' => '1500.00',
                'balance' => '1500.00',
                'due_date' => '30/12/2026',
                'invoice_title' => '2nd Term Tuition Fee',
                'receipt_no' => 'RCP-2026-0001',
                'payment_method' => 'CHAPA',
                'exam_name' => '1st Semester Final Exam',
                'academic_year' => '2019 E.C',
                'title' => 'Parents Meeting',
                'body' => 'Please attend the semester briefing on Saturday at 8:30 AM.',
                'employee_name' => 'Abebe Kebede',
                'payroll_title' => 'December 2026 Payroll',
                'net_pay' => '16340.00',
                'paid_date' => '2026-12-20',
            ],
            'service' => $service,
        ]);
    }

    public function update(Request $request, $id, AuditLogger $auditLogger)
    {
        $template = NotificationTemplate::findOrFail($id);

        $data = $request->validate([
            'channel' => 'required|in:SMS,EMAIL,BOTH',
            'preferred_language' => 'required|in:en,am,both',
            'email_subject' => 'nullable|string|max:200',
            'body_en' => 'required|string|max:1000',
            'body_am' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        $template->update([
            'channel' => $data['channel'],
            'preferred_language' => $data['preferred_language'],
            'email_subject' => trim((string) ($data['email_subject'] ?? '')) ?: null,
            'body_en' => trim($data['body_en']),
            'body_am' => trim((string) ($data['body_am'] ?? '')) ?: null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $auditLogger->record('notification_template.updated', $template, [
            'template_key' => $template->template_key,
            'preferred_language' => $template->preferred_language,
            'is_active' => $template->is_active,
        ]);

        return redirect()->route('settings.templates')
            ->with('active_template_id', $template->id)
            ->with('success', "Template \"{$template->name}\" updated.");
    }

    public function resetDefault($id, AuditLogger $auditLogger)
    {
        $template = NotificationTemplate::findOrFail($id);
        $defaults = NotificationTemplateService::DEFAULTS[$template->template_key] ?? null;

        if (!$defaults) {
            return redirect()->route('settings.templates')->with('error', 'No factory default available for this template.');
        }

        $template->update([
            'channel' => $defaults['channel'],
            'email_subject' => $defaults['email_subject'],
            'body_en' => $defaults['body_en'],
            'body_am' => $defaults['body_am'],
            'preferred_language' => $defaults['preferred_language'],
            'is_active' => true,
        ]);

        $auditLogger->record('notification_template.reset', $template, ['template_key' => $template->template_key]);

        return redirect()->route('settings.templates')
            ->with('active_template_id', $template->id)
            ->with('success', "Template \"{$template->name}\" restored to Ethiopian default.");
    }
}
