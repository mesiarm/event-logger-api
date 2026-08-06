<?php

namespace Tests\Feature;

use App\Jobs\ProcessIncomingEvent;
use App\Models\Client;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $response = $this->postJson('/api/events', [
            'event_type' => 'user.login',
            'payload' => ['foo' => 'bar'],
        ]);

        $response->assertStatus(401);
    }

    public function test_unauthenticated_requests_are_rejected_even_without_an_accept_header(): void
    {
        // Plain post() (unlike postJson()) does not set an Accept header,
        // which is what a lot of real HTTP clients do by default. This
        // must still 401, not redirect to a non-existent "login" route.
        $response = $this->post('/api/events', [
            'event_type' => 'user.login',
            'payload' => ['foo' => 'bar'],
        ]);

        $response->assertStatus(401);
    }

    public function test_inactive_clients_are_rejected(): void
    {
        $client = Client::factory()->inactive()->create();
        Sanctum::actingAs($client, ['events:write']);

        $response = $this->postJson('/api/events', [
            'event_type' => 'user.login',
            'payload' => ['foo' => 'bar'],
        ]);

        $response->assertStatus(403);
    }

    public function test_a_valid_event_is_accepted_and_dispatched(): void
    {
        Queue::fake();

        $client = Client::factory()->create();
        Sanctum::actingAs($client, ['events:write']);

        $response = $this->postJson('/api/events', [
            'event_type' => 'user.login',
            'payload' => ['ip' => '127.0.0.1'],
        ]);

        $response->assertStatus(202);

        Queue::assertPushed(ProcessIncomingEvent::class, function (ProcessIncomingEvent $job) use ($client) {
            return $job->clientId === $client->id && $job->eventType === 'user.login';
        });
    }

    public function test_a_dispatched_job_persists_an_event(): void
    {
        $client = Client::factory()->create();
        Sanctum::actingAs($client, ['events:write']);

        $response = $this->postJson('/api/events', [
            'event_type' => 'order.created',
            'payload' => ['order_id' => 42],
        ]);

        $response->assertStatus(202);

        $this->assertDatabaseHas('events', [
            'client_id' => $client->id,
            'event_type' => 'order.created',
        ]);

        $event = Event::first();
        $this->assertSame(['order_id' => 42], $event->payload);
    }

    public function test_a_malformed_payload_is_rejected(): void
    {
        $client = Client::factory()->create();
        Sanctum::actingAs($client, ['events:write']);

        $response = $this->postJson('/api/events', [
            'event_type' => 'user.login',
            'payload' => 'not-an-array',
        ]);

        $response->assertStatus(422);
    }
}
