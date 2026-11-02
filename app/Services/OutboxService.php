<?php

namespace App\Services;

use App\Models\NotificationOutbox;
use App\Models\Workspace;

class OutboxService
{
    /**
     * Queue a notification intent. Call inside the same transaction as the
     * domain write; delivery happens after commit through outbox:process.
     *
     * @param  array<string, mixed>  $payload
     */
    public function queue(
        ?Workspace $workspace,
        string $event,
        ?string $recipientEmail,
        array $payload = [],
    ): NotificationOutbox {
        return NotificationOutbox::query()->create([
            'workspace_id' => $workspace?->id,
            'event' => $event,
            'recipient_email' => $recipientEmail,
            'payload' => $payload,
            'status' => 'PENDING',
            'attempts' => 0,
            'available_at' => now(),
        ]);
    }
}
