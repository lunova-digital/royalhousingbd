<?php

namespace Modules\Notification\Support;

/** The events the admin can switch notifications on or off for. `email` is the default until the admin changes it. */
final class Events
{
    public const CATALOG = [
        'consultation.booked' => ['label' => 'Consultation booked', 'hint' => 'A visitor books a free consultation.', 'email' => true],
        'consultation.changed' => ['label' => 'Consultation confirmed, done or cancelled', 'hint' => 'The status of a booking changes in the admin.', 'email' => true],
        'consultation.reminder' => ['label' => 'Consultation reminder', 'hint' => 'About 24 hours before each pending or confirmed booking.', 'email' => true],
        'member.registered' => ['label' => 'New member', 'hint' => 'Someone creates an account or continues with Google.', 'email' => false],
        'lead.received' => ['label' => 'Contact message', 'hint' => 'A visitor sends the contact form. Turn the inbox off and the message is not stored.', 'email' => true],
    ];

    public static function keys(): array
    {
        return array_keys(self::CATALOG);
    }
}
