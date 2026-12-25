<?php

namespace Modules\Notification\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Modules\Consultation\Mail\ConsultationBooked;
use Modules\Consultation\Models\Consultation;
use Modules\Notification\Mail\NotificationMail;
use Modules\Notification\Services\MailConfig;
use Modules\Site\Site;

/** The email for one event, sent in the background; a failed send is retried twice. */
class SendNotificationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @param list<string> $to */
    public function __construct(
        public array $to,
        public string $event,
        public string $title,
        public ?string $body,
        public ?string $path,
        public array $data = [],
    ) {}

    /** @return list<int> seconds to wait before each retry */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(): void
    {
        // A worker that has been running a while must still use the SMTP settings saved since it started.
        MailConfig::apply();

        // A new booking keeps its own, fuller email.
        $consultation = $this->event === 'consultation.booked' ? Consultation::query()->find($this->data['id'] ?? 0) : null;
        $mail = $consultation
            ? new ConsultationBooked($consultation)
            : new NotificationMail($this->title, $this->body, $this->path ? Site::baseUrl().'/admin'.$this->path : null);

        Mail::to($this->to)->send($mail);
    }
}
