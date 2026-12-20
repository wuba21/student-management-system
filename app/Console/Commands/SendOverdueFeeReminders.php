<?php

namespace App\Console\Commands;

use App\Services\FeeReminderService;
use Illuminate\Console\Command;

class SendOverdueFeeReminders extends Command
{
    protected $signature = 'fees:send-reminders {--sms : Also send SMS reminders when SMS gateway is configured} {--all : Include all unpaid/partial invoices instead of only overdue}';

    protected $description = 'Dispatch fee due reminders using the fee_due_reminder template.';

    public function handle(FeeReminderService $reminders)
    {
        $summary = $reminders->sendReminders(
            null,
            null,
            (bool) $this->option('sms'),
            !(bool) $this->option('all')
        );

        $this->info("Processed {$summary['invoices']} invoice(s); {$summary['realtime_sent']} portal notification(s) and {$summary['sms_sent']} SMS sent.");

        return 0;
    }
}
