<?php

namespace App\Jobs;

use App\Models\Event;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessIncomingEvent implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     *
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly int $clientId,
        public readonly string $eventType,
        public readonly array $payload,
        public readonly ?string $ipAddress,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $delayMs = (int) config('events.processing_delay_ms');

        if ($delayMs > 0) {
            usleep($delayMs * 1000);
        }

        Event::create([
            'client_id' => $this->clientId,
            'event_type' => $this->eventType,
            'payload' => $this->payload,
            'ip_address' => $this->ipAddress,
            'created_at' => now(),
        ]);
    }
}
