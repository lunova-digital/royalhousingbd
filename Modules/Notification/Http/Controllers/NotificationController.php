<?php

namespace Modules\Notification\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Modules\Notification\Mail\NotificationMail;
use Modules\Notification\Models\AdminNotification;
use Modules\Notification\Models\MailSetting;
use Modules\Notification\Models\NotificationRule;
use Modules\Notification\Services\MailConfig;
use Modules\Notification\Support\Events;
use Modules\Site\Site;

/** The admin's inbox and the per-event switches, under /api/admin/notifications. */
class NotificationController
{
    public function index(Request $request): JsonResponse
    {
        $query = AdminNotification::query()->orderByDesc('id');
        if ($request->query('filter') === 'unread') {
            $query->unread();
        }
        $page = $query->paginate(max(1, min(100, (int) $request->query('per_page', 30))));

        return response()->json(['items' => $page->items(), 'total' => $page->total(), 'unread' => AdminNotification::query()->unread()->count()]);
    }

    public function unread(): JsonResponse
    {
        return response()->json(['unread' => AdminNotification::query()->unread()->count()]);
    }

    public function read(AdminNotification $notification): JsonResponse
    {
        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return $this->unread();
    }

    public function readAll(): JsonResponse
    {
        AdminNotification::query()->unread()->update(['read_at' => now()]);

        return $this->unread();
    }

    public function destroy(AdminNotification $notification): JsonResponse
    {
        $notification->delete();

        return $this->unread();
    }

    public function rules(): JsonResponse
    {
        return response()->json([
            'rules' => collect(Events::CATALOG)->map(function (array $event, string $key) {
                $rule = NotificationRule::for($key);

                return ['event' => $key, 'label' => $event['label'], 'hint' => $event['hint'], 'email_enabled' => $rule->email_enabled, 'inbox_enabled' => $rule->inbox_enabled, 'recipients' => (string) $rule->recipients];
            })->values(),
            'default_recipient' => (string) (Site::settings()['email'] ?? ''),
            'mailer' => config('mail.default'),
        ]);
    }

    public function saveRules(Request $request): JsonResponse
    {
        $data = $request->validate([
            'rules' => ['required', 'array'],
            'rules.*.event' => ['required', Rule::in(Events::keys())],
            'rules.*.email_enabled' => ['required', 'boolean'],
            'rules.*.inbox_enabled' => ['required', 'boolean'],
            'rules.*.recipients' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($data['rules'] as $i => $rule) {
            $recipients = trim((string) ($rule['recipients'] ?? ''));
            foreach ($recipients === '' ? [] : preg_split('/[\s,;]+/', $recipients) as $address) {
                if (filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
                    return response()->json(['message' => "“{$address}” is not an email address.", 'errors' => ["rules.$i.recipients" => ["“{$address}” is not an email address."]]], 422);
                }
            }
            NotificationRule::query()->updateOrCreate(['event' => $rule['event']], [
                'email_enabled' => $rule['email_enabled'],
                'inbox_enabled' => $rule['inbox_enabled'],
                'recipients' => $recipients === '' ? null : implode(', ', preg_split('/[\s,;]+/', $recipients)),
            ]);
        }

        return $this->rules();
    }

    /** Sends one real email now (not queued) so a wrong mail setup shows up here, not on a customer's booking. */
    public function test(string $event): JsonResponse
    {
        abort_unless(array_key_exists($event, Events::CATALOG), 404);
        $to = NotificationRule::for($event)->recipientList();
        if ($to === []) {
            return response()->json(['message' => 'Add a recipient, or set the contact email under Settings.'], 422);
        }
        try {
            Mail::to($to)->send(new NotificationMail('Test: '.Events::CATALOG[$event]['label'], 'This is a test of the “'.Events::CATALOG[$event]['label'].'” email.', Site::baseUrl().'/admin/notifications/settings'));
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'The email could not be sent: '.$e->getMessage()], 422);
        }

        return response()->json(['message' => 'Sent to '.implode(', ', $to).(config('mail.default') === 'log' ? ' (the mailer is "log": written to the log, not delivered)' : '').'.']);
    }

    /** The saved email server; the password itself is never sent back, only whether one is stored. */
    public function smtp(): JsonResponse
    {
        $m = MailSetting::current();

        return response()->json(['smtp' => $this->smtpPayload($m)]);
    }

    public function saveSmtp(Request $request): JsonResponse
    {
        $data = $this->validateSmtp($request);
        $m = MailSetting::query()->first() ?? new MailSetting;
        $m->fill([
            'enabled' => $data['enabled'],
            'host' => $data['host'] ?? null,
            'port' => $data['port'],
            'encryption' => $data['encryption'],
            'username' => $data['username'] ?? null,
            'from_address' => $data['from_address'] ?? null,
            'from_name' => $data['from_name'] ?? null,
        ]);
        // An empty password box keeps the stored one; "clear_password" removes it.
        if (filled($data['password'] ?? null)) {
            $m->password = $data['password'];
        } elseif ($data['clear_password'] ?? false) {
            $m->password = null;
        }
        $m->save();
        MailConfig::apply();

        return response()->json(['smtp' => $this->smtpPayload($m)]);
    }

    /** Sends one email through the values on screen (saved or not), so a wrong password shows here and not on a customer's booking. */
    public function testSmtp(Request $request): JsonResponse
    {
        $data = $this->validateSmtp($request, requireHost: true);
        $request->validate(['to' => ['required', 'email', 'max:190']]);

        $stored = MailSetting::current();
        $candidate = new MailSetting(['host' => $data['host'], 'port' => $data['port'], 'encryption' => $data['encryption'], 'username' => $data['username'] ?? null]);
        $candidate->password = filled($data['password'] ?? null) ? $data['password'] : $stored->password;
        $fromAddress = $data['from_address'] ?? $stored->from_address ?: config('mail.from.address');
        $fromName = $data['from_name'] ?? $stored->from_name ?: config('mail.from.name');

        try {
            $mailer = Mail::build($candidate->mailerConfig());
            $mailer->alwaysFrom($fromAddress, $fromName);
            $mailer->to($request->input('to'))->send(new NotificationMail('Test email from '.(Site::settings()['site_name'] ?? 'the site'), 'If you can read this, the email server settings work.', Site::baseUrl().'/admin/notifications/settings'));
        } catch (\Throwable $e) {
            return response()->json(['message' => 'The email could not be sent: '.$this->cleanError($e)], 422);
        }

        return response()->json(['message' => 'Sent to '.$request->input('to').'. Check that inbox (and spam).']);
    }

    private function validateSmtp(Request $request, bool $requireHost = false): array
    {
        $enabled = $request->boolean('enabled');

        return $request->validate([
            'enabled' => ['required', 'boolean'],
            'host' => [($enabled || $requireHost) ? 'required' : 'nullable', 'string', 'max:190', 'regex:/^[A-Za-z0-9.-]+$/'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['required', Rule::in(MailSetting::ENCRYPTIONS)],
            'username' => ['nullable', 'string', 'max:190'],
            'password' => ['nullable', 'string', 'max:500'],
            'clear_password' => ['sometimes', 'boolean'],
            'from_address' => [$enabled ? 'required' : 'nullable', 'email', 'max:190'],
            'from_name' => ['nullable', 'string', 'max:120'],
        ], ['host.regex' => 'The host should look like mail.example.com (no http:// and no port).']);
    }

    private function smtpPayload(MailSetting $m): array
    {
        return [
            'enabled' => (bool) $m->enabled,
            'host' => (string) $m->host,
            'port' => (int) $m->port,
            'encryption' => $m->encryption,
            'username' => (string) $m->username,
            'has_password' => filled($m->password),
            'from_address' => (string) $m->from_address,
            'from_name' => (string) $m->from_name,
        ];
    }

    /** The server's reply without any secret that might be echoed in it. */
    private function cleanError(\Throwable $e): string
    {
        return mb_substr(trim(preg_replace('/\s+/', ' ', $e->getMessage())), 0, 300);
    }
}
