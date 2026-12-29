<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A streamer or mod who logged in with Twitch. refresh_token is null once Twitch rejected it,
 * the connections come back to life when the user logs in again.
 */
#[Fillable(['twitch_id', 'display_name', 'access_token', 'refresh_token'])]
#[Hidden(['access_token', 'refresh_token'])]
class User extends Authenticatable
{
    public function connections(): HasMany
    {
        return $this->hasMany(ChannelConnection::class);
    }

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
        ];
    }
}
