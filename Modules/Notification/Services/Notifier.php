<?php

namespace Modules\Notification\Services;

use Modules\Account\Models\Member;
use Modules\Consultation\Models\Consultation;
use Modules\Notification\Jobs\SendNotificationEmail;
use Modules\Notification\Models\AdminNotification;
use Modules\Notification\Models\Lead;
use Modules\Notification\Models\NotificationRule;

/**
 * The one place the site tells the admin something happened: it writes the inbox line
 * when the event's inbox is on and queues the email when its email is on. Whatever goes
 * wrong here is reported, never thrown, so a booking or a sign-up is never lost to it.
 */
class Notifier
{
    public static function dispatch(string $event, string $title, ?string $body = null, ?string $path = null, array $data = []): void
    {
        try {
            $rule = NotificationRule::for($event);
            if ($rule->inbox_enabled) {
                AdminNotification::query()->create(['event' => $event, 'title' => $title, 'body' => $body, 'url' => $path, 'data' => $data ?: null]);
            }
            $to = $rule->email_enabled ? $rule->recipientList() : [];
            if ($to !== []) {
                SendNotificationEmail::dispatch($to, $event, $title, $body, $path, $data);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function consultationBooked(Consultation $c): void
    {
        self::dispatch('consultation.booked', 'New consultation: '.$c->name, self::when($c).' · '.$c->phone, '/consultations', ['id' => $c->id, 'reference' => $c->reference]);
    }

    public static function consultationChanged(Consultation $c, string $from): void
    {
        self::dispatch('consultation.changed', 'Consultation '.$c->status.': '.$c->name, self::when($c).' · was '.$from, '/consultations', ['id' => $c->id, 'reference' => $c->reference]);
    }

    public static function consultationReminder(Consultation $c): void
    {
        self::dispatch('consultation.reminder', 'Coming up: '.$c->name, self::when($c).' · '.$c->phone, '/consultations', ['id' => $c->id, 'reference' => $c->reference]);
    }

    public static function memberRegistered(Member $m): void
    {
        self::dispatch('member.registered', 'New member: '.$m->displayName(), $m->email ?: $m->phone, null, ['id' => $m->id]);
    }

    public static function leadReceived(Lead $l): void
    {
        self::dispatch('lead.received', 'Contact message from '.$l->name, trim(($l->subject ? $l->subject.' · ' : '').($l->phone ?: $l->email)."\n\n".$l->message), '/leads', ['id' => $l->id]);
    }

    private static function when(Consultation $c): string
    {
        return $c->startsAt()->format('D j M, g:i A');
    }
}
