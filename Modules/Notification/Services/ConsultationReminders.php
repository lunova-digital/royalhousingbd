<?php

namespace Modules\Notification\Services;

use Modules\Consultation\Models\Consultation;

/** Sent from the scheduler every few minutes: one reminder per booking, about a day ahead. */
class ConsultationReminders
{
    public static function send(): int
    {
        $sent = 0;
        Consultation::query()
            ->whereIn('status', Consultation::ACTIVE)
            ->whereNull('reminder_sent_at')
            ->where('scheduled_at', '>', now())
            ->where('scheduled_at', '<=', now()->addHours(24))
            ->orderBy('scheduled_at')
            ->each(function (Consultation $c) use (&$sent) {
                // Mark first: a failing mail must not remind again every few minutes.
                $c->forceFill(['reminder_sent_at' => now()])->save();
                Notifier::consultationReminder($c);
                $sent++;
            });

        return $sent;
    }
}
