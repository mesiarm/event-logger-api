<?php

namespace Tests\Feature;

use App\Models\Client;
use Database\Factories\ClientFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_credentials_return_a_token(): void
    {
        $client = Client::factory()->create();

        $response = $this->postJson('/api/login', [
            'client_id' => $client->id,
            'secret' => ClientFactory::PLAIN_SECRET,
        ]);

        $response->assertStatus(200)->assertJsonStructure(['token']);
    }

    public function test_wrong_secret_is_rejected(): void
    {
        $client = Client::factory()->create();

        $response = $this->postJson('/api/login', [
            'client_id' => $client->id,
            'secret' => 'not-the-right-secret',
        ]);

        $response->assertStatus(401);
    }

    public function test_unknown_client_id_is_rejected_with_the_same_generic_error(): void
    {
        $response = $this->postJson('/api/login', [
            'client_id' => 999999,
            'secret' => ClientFactory::PLAIN_SECRET,
        ]);

        $response->assertStatus(401)->assertJson(['message' => 'Invalid credentials.']);
    }

    public function test_inactive_clients_are_rejected(): void
    {
        $client = Client::factory()->inactive()->create();

        $response = $this->postJson('/api/login', [
            'client_id' => $client->id,
            'secret' => ClientFactory::PLAIN_SECRET,
        ]);

        $response->assertStatus(403);
    }

    public function test_the_issued_token_actually_works_and_carries_the_right_abilities(): void
    {
        $client = Client::factory()->admin()->create();

        $token = $this->postJson('/api/login', [
            'client_id' => $client->id,
            'secret' => ClientFactory::PLAIN_SECRET,
        ])->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/admin/stats')
            ->assertStatus(200);
    }

    public function test_repeated_failed_attempts_are_rate_limited(): void
    {
        $client = Client::factory()->create();

        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/login', [
                'client_id' => $client->id,
                'secret' => 'wrong',
            ])->assertStatus(401);
        }

        $this->postJson('/api/login', [
            'client_id' => $client->id,
            'secret' => 'wrong',
        ])->assertStatus(429);
    }
}
