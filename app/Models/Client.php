<?php

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'is_active', 'is_admin', 'client_secret'])]
#[Hidden(['client_secret'])]
class Client extends Model implements AuthenticatableContract
{
    /** @use HasFactory<ClientFactory> */
    use Authenticatable, HasApiTokens, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_admin' => 'boolean',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function tokenAbilities(): array
    {
        $abilities = ['events:write', 'stats:read'];

        if ($this->is_admin) {
            $abilities[] = 'stats:admin';
        }

        return $abilities;
    }
}
