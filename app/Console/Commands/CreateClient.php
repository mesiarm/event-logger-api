<?php

namespace App\Console\Commands;

use App\Models\Client;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Signature('client:create {name} {--admin : Grant this client the stats:admin ability}')]
#[Description('Create a new API client, its login secret, and an initial access token')]
class CreateClient extends Command
{
    public function handle(): int
    {
        $secret = Str::random(40);

        $client = Client::create([
            'name' => $this->argument('name'),
            'is_active' => true,
            'is_admin' => $this->option('admin'),
            'client_secret' => Hash::make($secret),
        ]);

        $token = $client->createToken('api-token', $client->tokenAbilities())->plainTextToken;

        $this->info("Client #{$client->id} \"{$client->name}\" created.");
        $this->warn('Save these now, they will not be shown again:');
        $this->line("  Initial token: {$token}");
        $this->line("  Client ID:     {$client->id}");
        $this->line("  Secret:        {$secret}");
        $this->newLine();
        $this->line('The secret can be exchanged for new tokens at any time via POST /api/login.');

        return self::SUCCESS;
    }
}
