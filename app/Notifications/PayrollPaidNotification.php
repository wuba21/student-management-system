<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PayrollPaidNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @var array
     */
    protected $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $schoolName = (string) ($this->payload['school_name'] ?? config('app.name', 'TINISHU METTI HIGH SCHOOL'));
        $employeeName = (string) ($this->payload['employee_name'] ?? 'Staff Member');
        $runTitle = (string) ($this->payload['run_title'] ?? 'Monthly Payroll');
        $period = (string) ($this->payload['period'] ?? '');
        $paidAt = (string) ($this->payload['paid_at'] ?? date('Y-m-d'));
        $currency = (string) ($this->payload['currency'] ?? 'ETB');

        $basic = number_format((float) ($this->payload['basic_salary'] ?? 0), 2);
        $allowances = number_format((float) ($this->payload['total_allowances'] ?? 0), 2);
        $gross = number_format((float) ($this->payload['gross_pay'] ?? 0), 2);
        $incomeTax = number_format((float) ($this->payload['income_tax'] ?? 0), 2);
        $pension = number_format((float) ($this->payload['pension_deduction'] ?? 0), 2);
        $otherDeductions = (float) ($this->payload['other_deductions'] ?? 0);
        $net = number_format((float) ($this->payload['net_pay'] ?? 0), 2);
        $payslipUrl = (string) ($this->payload['payslip_url'] ?? url('/dashboard'));

        $mail = (new MailMessage())
            ->subject("Salary Paid ({$currency} {$net}) - {$runTitle}")
            ->greeting("Hello {$employeeName},")
            ->line("Your salary for {$runTitle}" . ($period !== '' ? " ({$period})" : '') . " has been approved and marked as PAID on {$paidAt}.")
            ->line("Salary Breakdown ({$currency}):")
            ->line("• Basic Salary: {$currency} {$basic}")
            ->line("• Allowances: {$currency} {$allowances}")
            ->line("• Gross Pay: {$currency} {$gross}")
            ->line("• Income Tax: {$currency} {$incomeTax}")
            ->line("• Employee Pension: {$currency} {$pension}");

        if ($otherDeductions > 0) {
            $mail->line("• Other Deductions: {$currency} " . number_format($otherDeductions, 2));
        }

        return $mail
            ->line("• Net Pay: {$currency} {$net}")
            ->action('View Payslip', $payslipUrl)
            ->salutation("Regards,\n{$schoolName}");
    }
}
