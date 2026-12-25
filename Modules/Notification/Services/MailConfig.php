<?php

namespace Modules\Notification\Services;

use Illuminate\Support\Facades\Mail;
use Modules\Notification\Models\MailSetting;

/**
 * Lets the admin's SMTP settings replace the server's MAIL_* values. When they are switched on
 * every email (notifications, password resets) goes through them; otherwise .env is used as before.
 */
class MailConfig
{
    public static function apply(): void
    {
        try {
            $setting = MailSetting::query()->first();
        } catch (\Throwable) {
            return; // before the migration has run (a fresh install, a deploy in progress)
        }
        if (! $setting || ! $setting->enabled || ! $setting->host) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => $setting->mailerConfig(),
            'mail.from.address' => $setting->from_address ?: config('mail.from.address'),
            'mail.from.name' => $setting->from_name ?: config('mail.from.name'),
        ]);
        Mail::purge('smtp');
    }
}
