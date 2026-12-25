<?php

namespace Modules\Notification\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Modules\Notification\Mail\NotificationMail;
use Modules\Notification\Models\AdminNotification;
use Modules\Notification\Models\NotificationRule;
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
}
