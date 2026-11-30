<?php

namespace App\Console\Commands;

use App\Models\FollowUp;
use App\Notifications\CrmEventNotification;
use Illuminate\Console\Command;

class MarkOverdueFollowUpsCommand extends Command
{
    protected $signature = 'crm:mark-overdue-follow-ups';
    protected $description = 'Mark pending CRM follow-ups overdue and deliver due reminders';

    public function handle(): int
    {
        $reminders = FollowUp::with('assignedTo')->whereIn('status', ['pending', 'in progress'])->whereNotNull('reminder_at')->whereNull('reminder_notified_at')->where('reminder_at', '<=', now())->get();
        foreach ($reminders as $followUp) {
            if ($followUp->assignedTo) $followUp->assignedTo->notify(new CrmEventNotification('follow_up_reminder', 'A CRM follow-up reminder is due.', ['follow_up_id' => $followUp->id]));
            $followUp->update(['reminder_notified_at' => now()]);
        }

        $overdue = FollowUp::with('assignedTo')->whereIn('status', ['pending', 'in progress'])->where('due_at', '<', now())->get();
        foreach ($overdue as $followUp) {
            $followUp->update(['status' => 'overdue']);
            if ($followUp->assignedTo) $followUp->assignedTo->notify(new CrmEventNotification('follow_up_overdue', 'A CRM follow-up is overdue.', ['follow_up_id' => $followUp->id]));
        }

        $this->info('Delivered '.count($reminders).' reminder(s) and marked '.$overdue->count().' follow-up(s) overdue.');
        return self::SUCCESS;
    }
}
