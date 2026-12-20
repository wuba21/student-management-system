<?php

namespace App\Http\Controllers\Backend;

use App\AcademicYear;
use App\Employee;
use App\EmployeeSalaryStructure;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\Notifications\PayrollPaidNotification;
use App\PayrollItem;
use App\PayrollRun;
use App\Services\AuditLogger;
use App\Services\RealtimeNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

class PayrollController extends Controller
{
    public function structures()
    {
        $employees = Employee::where('status', AppHelper::ACTIVE)->orderBy('name')->get();
        $structures = EmployeeSalaryStructure::with('employee')->get()->keyBy('employee_id');

        return view('backend.payroll.structures', compact('employees', 'structures'));
    }

    public function storeStructure(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'basic_salary' => 'required|numeric|min:0|max:9999999',
            'housing_allowance' => 'nullable|numeric|min:0|max:9999999',
            'transport_allowance' => 'nullable|numeric|min:0|max:9999999',
            'position_allowance' => 'nullable|numeric|min:0|max:9999999',
            'employee_pension_rate' => 'nullable|numeric|min:0|max:25',
            'employer_pension_rate' => 'nullable|numeric|min:0|max:25',
            'bank_name' => 'nullable|string|max:120',
            'bank_account' => 'nullable|string|max:80',
        ]);

        $structure = EmployeeSalaryStructure::updateOrCreate(
            ['employee_id' => $data['employee_id']],
            [
                'basic_salary' => $data['basic_salary'],
                'housing_allowance' => $data['housing_allowance'] ?? 0,
                'transport_allowance' => $data['transport_allowance'] ?? 0,
                'position_allowance' => $data['position_allowance'] ?? 0,
                'employee_pension_rate' => $data['employee_pension_rate'] ?? 7.00,
                'employer_pension_rate' => $data['employer_pension_rate'] ?? 11.00,
                'bank_name' => $data['bank_name'] ?? null,
                'bank_account' => $data['bank_account'] ?? null,
                'status' => AppHelper::ACTIVE,
            ]
        );

        $auditLogger->record('payroll.structure_saved', $structure);

        return redirect()->route('payroll.structures')->with('success', 'Employee salary structure saved (ETB).');
    }

    public function runs()
    {
        $runs = PayrollRun::withCount('items')->orderBy('payroll_year', 'desc')->orderBy('payroll_month', 'desc')->get();
        $academicYears = AcademicYear::where('status', AppHelper::ACTIVE)->orderBy('id', 'desc')->pluck('title', 'id');

        return view('backend.payroll.runs', compact('runs', 'academicYears'));
    }

    public function generateRun(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'academic_year_id' => 'nullable|integer|exists:academic_years,id',
            'payroll_month' => 'required|integer|min:1|max:12',
            'payroll_year' => 'required|integer|min:2000|max:2100',
            'title' => 'required|string|max:160',
        ]);

        if (PayrollRun::where('payroll_year', $data['payroll_year'])->where('payroll_month', $data['payroll_month'])->exists()) {
            return redirect()->route('payroll.runs')
                ->with('error', 'A payroll run already exists for that month and year.');
        }

        $structures = EmployeeSalaryStructure::with('employee')
            ->where('status', AppHelper::ACTIVE)
            ->whereHas('employee', function ($q) {
                $q->where('status', AppHelper::ACTIVE);
            })
            ->get();

        if ($structures->isEmpty()) {
            return redirect()->route('payroll.runs')
                ->with('warning', 'Configure at least one active employee salary structure before generating payroll.');
        }

        $run = DB::transaction(function () use ($data, $structures) {
            $run = PayrollRun::create([
                'academic_year_id' => $data['academic_year_id'] ?? null,
                'payroll_month' => $data['payroll_month'],
                'payroll_year' => $data['payroll_year'],
                'title' => $data['title'],
                'status' => 'DRAFT',
            ]);

            foreach ($structures as $structure) {
                $basic = round((float) $structure->basic_salary, 2);
                $allowances = round(
                    (float) $structure->housing_allowance
                    + (float) $structure->transport_allowance
                    + (float) $structure->position_allowance,
                    2
                );
                $gross = round($basic + $allowances, 2);
                $pension = round($basic * ((float) $structure->employee_pension_rate / 100), 2);
                $taxable = max(0, $gross - (float) $structure->transport_allowance);
                $incomeTax = self::calculateEthiopianIncomeTax($taxable);
                $net = max(0, round($gross - $incomeTax - $pension, 2));

                PayrollItem::create([
                    'payroll_run_id' => $run->id,
                    'employee_id' => $structure->employee_id,
                    'basic_salary' => $basic,
                    'total_allowances' => $allowances,
                    'gross_pay' => $gross,
                    'income_tax' => $incomeTax,
                    'pension_deduction' => $pension,
                    'other_deductions' => 0,
                    'net_pay' => $net,
                    'payment_status' => 'PENDING',
                ]);
            }

            return $run;
        });

        $auditLogger->record('payroll.run_generated', $run, ['items_count' => $structures->count()]);

        return redirect()->route('payroll.run_show', $run->id)->with('success', 'Monthly payroll run generated.');
    }

    public function showRun($id)
    {
        $run = PayrollRun::with(['items.employee', 'approver'])->findOrFail($id);

        return view('backend.payroll.show', compact('run'));
    }

    public function approveRun($id, AuditLogger $auditLogger, ?RealtimeNotificationService $realtimeNotifications = null)
    {
        $run = PayrollRun::findOrFail($id);
        $paidDate = now()->toDateString();
        $pendingItemIds = [];

        DB::transaction(function () use ($run, $paidDate, &$pendingItemIds) {
            $pendingItemIds = PayrollItem::where('payroll_run_id', $run->id)
                ->where('payment_status', '!=', 'PAID')
                ->pluck('id')
                ->all();

            $run->status = 'PAID';
            $run->approved_by = auth()->id();
            $run->approved_at = now();
            $run->save();

            PayrollItem::where('payroll_run_id', $run->id)->update([
                'payment_status' => 'PAID',
                'paid_at' => $paidDate,
            ]);
        });

        $notificationStats = $this->dispatchPayrollPaidNotifications(
            $run,
            $pendingItemIds,
            $paidDate,
            $realtimeNotifications ?: app(RealtimeNotificationService::class)
        );

        $auditLogger->record('payroll.run_approved_and_paid', $run, $notificationStats);

        $message = "Payroll run approved and marked paid. {$notificationStats['emailed']} email notification(s) queued.";
        if ($notificationStats['missing_email'] > 0) {
            $message .= " ({$notificationStats['missing_email']} employee(s) have no email address on file.)";
        }

        return redirect()->route('payroll.run_show', $run->id)->with('success', $message);
    }

    private function dispatchPayrollPaidNotifications(
        PayrollRun $run,
        array $itemIds,
        string $paidDate,
        RealtimeNotificationService $realtimeNotifications
    ): array {
        if (empty($itemIds)) {
            return ['emailed' => 0, 'missing_email' => 0, 'failed' => 0];
        }

        $instituteSettings = Schema::hasTable('app_metas')
            ? AppHelper::getAppSettings('institute_settings')
            : [];
        $schoolName = (string) ($instituteSettings['name'] ?? config('app.name', 'TINISHU METTI HIGH SCHOOL'));
        $currency = (string) config('app.currency_symbol', 'ETB');
        $period = sprintf('%02d/%04d', (int) $run->payroll_month, (int) $run->payroll_year);

        $items = PayrollItem::with(['employee.user'])
            ->whereIn('id', $itemIds)
            ->get();

        $emailed = 0;
        $missingEmail = 0;
        $failed = 0;

        foreach ($items as $item) {
            $employee = $item->employee;
            $employeeEmail = trim((string) optional($employee)->email);
            $userEmail = trim((string) optional(optional($employee)->user)->email);
            $recipientEmail = filter_var($employeeEmail, FILTER_VALIDATE_EMAIL)
                ? $employeeEmail
                : (filter_var($userEmail, FILTER_VALIDATE_EMAIL) ? $userEmail : null);

            if ($recipientEmail !== null) {
                try {
                    Notification::route('mail', $recipientEmail)->notify(new PayrollPaidNotification([
                        'school_name' => $schoolName,
                        'employee_name' => optional($employee)->name ?: 'Staff Member',
                        'run_title' => $run->title,
                        'period' => $period,
                        'paid_at' => (string) ($item->paid_at ?: $paidDate),
                        'currency' => $currency,
                        'basic_salary' => $item->basic_salary,
                        'total_allowances' => $item->total_allowances,
                        'gross_pay' => $item->gross_pay,
                        'income_tax' => $item->income_tax,
                        'pension_deduction' => $item->pension_deduction,
                        'other_deductions' => $item->other_deductions,
                        'net_pay' => $item->net_pay,
                        'payslip_url' => route('payroll.payslip', $item->id),
                    ]));
                    $emailed++;
                } catch (\Throwable $exception) {
                    $failed++;
                    Log::warning('Payroll payment email dispatch failed.', [
                        'payroll_run_id' => $run->id,
                        'payroll_item_id' => $item->id,
                        'email' => $recipientEmail,
                        'exception' => $exception->getMessage(),
                    ]);
                }
            } else {
                $missingEmail++;
            }

            if (optional($employee)->user) {
                $netPayLabel = $currency.' '.number_format((float) $item->net_pay, 2);
                $paidAtLabel = (string) ($item->paid_at ?: $paidDate);
                $fallbackMsg = "Salary paid for {$run->title}: {$netPayLabel}.";
                $renderedMsg = app(\App\Services\NotificationTemplateService::class)->render('payroll_paid', [
                    'employee_name' => $employee->name ?? '',
                    'payroll_title' => $run->title,
                    'net_pay' => $netPayLabel,
                    'paid_date' => $paidAtLabel,
                ], $fallbackMsg) ?: $fallbackMsg;

                $realtimeNotifications->notifyUsers(
                    $employee->user,
                    'success',
                    $renderedMsg
                );

                if (request()->boolean('send_sms') && !empty($employee->phone_no)) {
                    $smsService = app(\App\Services\SmsNotificationService::class);
                    if ($smsService->isConfigured()) {
                        $smsService->send($employee->phone_no, $renderedMsg);
                    }
                }
            }
        }

        return [
            'emailed' => $emailed,
            'missing_email' => $missingEmail,
            'failed' => $failed,
        ];
    }

    public function payslip($itemId)
    {
        $item = PayrollItem::with(['payrollRun', 'employee'])->findOrFail($itemId);

        return view('backend.payroll.payslip', compact('item'));
    }

    public static function calculateEthiopianIncomeTax(float $taxableIncome): float
    {
        if ($taxableIncome <= 600) {
            return 0.0;
        }
        if ($taxableIncome <= 1650) {
            return round($taxableIncome * 0.10 - 60, 2);
        }
        if ($taxableIncome <= 3200) {
            return round($taxableIncome * 0.15 - 142.50, 2);
        }
        if ($taxableIncome <= 5250) {
            return round($taxableIncome * 0.20 - 302.50, 2);
        }
        if ($taxableIncome <= 7800) {
            return round($taxableIncome * 0.25 - 565.00, 2);
        }
        if ($taxableIncome <= 10900) {
            return round($taxableIncome * 0.30 - 955.00, 2);
        }

        return round($taxableIncome * 0.35 - 1500.00, 2);
    }
}
