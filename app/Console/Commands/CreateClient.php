<?php

namespace App\Console\Commands;

use App\Models\Client;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('client:create {name} {--admin : Grant this client the stats:admin ability}')]
#[Description('Create a new API client and issue its access token')]
class CreateClient extends Command
{
    public function handle(): int
    {
        $client = Client::create([
            'name' => $this->argument('name'),
            'is_active' => true,
        ]);

        $abilities = ['events:write', 'stats:read'];

        if ($this->option('admin')) {
            $abilities[] = 'stats:admin';
        }

        $token = $client->createToken('api-token', $abilities)->plainTextToken;

        $this->info("Client #{$client->id} \"{$client->name}\" created.");
        $this->warn('Save this token now, it will not be shown again:');
        $this->line($token);

        return self::SUCCESS;
    }
}
