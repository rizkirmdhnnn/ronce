<?php

namespace App\Console\Commands;

use App\Mail\OutboxMessage;
use App\Models\NotificationOutbox;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class ProcessOutbox extends Command
{
    protected $signature = 'outbox:process {--limit=50}';

    protected $description = 'Send pending transactional notifications from the outbox';

    public function handle(): int
    {
        $sent = 0;
        $failed = 0;

        $events = NotificationOutbox::query()
            ->where('status', 'PENDING')
            ->where(function ($query) {
                $query->whereNull('available_at')->orWhere('available_at', '<=', now());
            })
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get();

        foreach ($events as $event) {
            if ($event->recipient_email === null || $event->recipient_email === '') {
                $event->update(['status' => 'SKIPPED', 'last_error' => 'No recipient email']);

                continue;
            }

            try {
                Mail::to($event->recipient_email)->send(new OutboxMessage($event));

                $event->update([
                    'status' => 'SENT',
                    'sent_at' => now(),
                    'attempts' => $event->attempts + 1,
                    'last_error' => null,
                ]);
                $sent++;
            } catch (\Throwable $exception) {
                $attempts = $event->attempts + 1;
                $delay = min(60, 2 ** $attempts);

                $event->update([
                    'status' => $attempts >= 5 ? 'FAILED' : 'PENDING',
                    'attempts' => $attempts,
                    'available_at' => now()->addMinutes($delay),
                    'last_error' => mb_substr($exception->getMessage(), 0, 1000),
                ]);
                $failed++;
            }
        }

        $this->info("Outbox processed: {$sent} sent, {$failed} failed/retried.");

        return self::SUCCESS;
    }
}
