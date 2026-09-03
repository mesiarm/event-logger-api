<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Event;
use App\Models\User;
use Database\Factories\ClientFactory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $admin = Client::factory()->admin()->create(['name' => 'Admin Client']);
        $regular = Client::factory()->count(3)->create();
        Client::factory()->inactive()->create(['name' => 'Disabled Client']);

        foreach ($regular->push($admin) as $client) {
            foreach (range(1, fake()->numberBetween(5, 20)) as $i) {
                Event::factory()->for($client)->create([
                    'created_at' => now()
                        ->subDays(fake()->numberBetween(0, 6))
                        ->subMinutes(fake()->numberBetween(0, 1440)),
                ]);
            }
        }

        $this->command?->info('Seeded clients all share the login secret: '.ClientFactory::PLAIN_SECRET);
        $this->command?->table(
            ['ID', 'Name', 'Admin', 'Active'],
            Client::query()->orderBy('id')->get(['id', 'name', 'is_admin', 'is_active'])
                ->map(fn (Client $client) => [
                    $client->id,
                    $client->name,
                    $client->is_admin ? 'yes' : 'no',
                    $client->is_active ? 'yes' : 'no',
                ])
                ->all()
        );
    }
}
