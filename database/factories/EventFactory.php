<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'event_type' => fake()->randomElement(['user.login', 'user.logout', 'order.created', 'payment.failed']),
            'payload' => ['message' => fake()->sentence()],
            'ip_address' => fake()->ipv4(),
            'created_at' => now(),
        ];
    }
}
