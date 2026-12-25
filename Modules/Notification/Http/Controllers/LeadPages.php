<?php

namespace Modules\Notification\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Notification\Models\Lead;
use Modules\Notification\Models\NotificationRule;
use Modules\Notification\Services\Notifier;

/** The public contact form's copy of a message. The visitor still sends it on WhatsApp; this only tells the admin. */
class LeadPages
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'subject' => ['nullable', 'string', 'max:80'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        // With the inbox switched off for contact messages nothing about the visitor is stored.
        if (! NotificationRule::for('lead.received')->inbox_enabled) {
            return response()->json([], 204);
        }

        $lead = Lead::query()->create($data + ['locale' => app()->getLocale(), 'source_url' => substr((string) $request->headers->get('referer'), 0, 500) ?: null]);
        Notifier::leadReceived($lead);

        return response()->json([], 201);
    }
}
