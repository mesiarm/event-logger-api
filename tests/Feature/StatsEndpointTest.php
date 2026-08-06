<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StatsEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_client_only_sees_its_own_stats(): void
    {
        $client = Client::factory()->create();
        $otherClient = Client::factory()->create();

        Event::factory()->for($client)->count(3)->create(['event_type' => 'user.login']);
        Event::factory()->for($otherClient)->count(5)->create(['event_type' => 'user.login']);

        Sanctum::actingAs($client, ['stats:read']);

        $response = $this->getJson('/api/stats');

        $response->assertStatus(200)
            ->assertJson(['total_events' => 3]);
    }

    public function test_admin_stats_require_the_admin_ability(): void
    {
        $client = Client::factory()->create();
        Sanctum::actingAs($client, ['stats:read']);

        $this->getJson('/api/admin/stats')->assertStatus(403);
    }

    public function test_admin_stats_return_a_global_aggregate_with_the_admin_ability(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();

        Event::factory()->for($clientA)->count(2)->create();
        Event::factory()->for($clientB)->count(4)->create();

        Sanctum::actingAs($clientA, ['stats:admin']);

        $response = $this->getJson('/api/admin/stats');

        $response->assertStatus(200)
            ->assertJson(['total_events' => 6]);
    }
}
