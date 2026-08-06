<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RateLimitMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_blocks_requests_once_the_per_minute_limit_is_exceeded(): void
    {
        config(['events.rate_limit_per_minute' => 2]);

        $client = Client::factory()->create();
        Sanctum::actingAs($client, ['stats:read']);

        $this->getJson('/api/stats')->assertStatus(200);
        $this->getJson('/api/stats')->assertStatus(200);

        $response = $this->getJson('/api/stats');

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
    }

    public function test_the_limit_resets_after_the_decay_window(): void
    {
        config(['events.rate_limit_per_minute' => 1]);

        $client = Client::factory()->create();
        Sanctum::actingAs($client, ['stats:read']);

        $this->getJson('/api/stats')->assertStatus(200);
        $this->getJson('/api/stats')->assertStatus(429);

        $this->travel(61)->seconds();

        $this->getJson('/api/stats')->assertStatus(200);
    }
}
