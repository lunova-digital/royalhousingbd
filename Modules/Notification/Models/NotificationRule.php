<?php

namespace Modules\Notification\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Notification\Support\Events;
use Modules\Site\Site;

/** What the admin chose for one event: email on/off, inbox on/off, who receives the email. */
class NotificationRule extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['email_enabled' => 'boolean', 'inbox_enabled' => 'boolean'];
    }

    /** The saved rule, or the event's default when the admin never touched it. */
    public static function for(string $event): self
    {
        return self::query()->where('event', $event)->first()
            ?? new self(['event' => $event, 'email_enabled' => Events::CATALOG[$event]['email'] ?? false, 'inbox_enabled' => true, 'recipients' => null]);
    }

    /** @return list<string> valid addresses: the rule's own, else the site's contact email */
    public function recipientList(): array
    {
        $raw = trim((string) $this->recipients) !== '' ? (string) $this->recipients : (string) (Site::settings()['email'] ?? '');

        return array_values(array_unique(array_filter(
            preg_split('/[\s,;]+/', $raw) ?: [],
            fn (string $address) => filter_var($address, FILTER_VALIDATE_EMAIL) !== false,
        )));
    }
}
