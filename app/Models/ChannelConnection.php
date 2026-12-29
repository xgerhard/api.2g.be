<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A channel that may be read with the login of this user, either the streamer or a mod.
 * Bots use the token of the connection, it gives access to this channel only.
 */
#[Fillable(['broadcaster_id', 'broadcaster_name'])]
class ChannelConnection extends Model
{
    protected static function booted(): void
    {
        static::creating(fn (self $connection) => $connection->token ??= self::newToken());
    }

    public static function newToken(): string
    {
        return Str::random(32);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isOwner(): bool
    {
        return $this->broadcaster_id === $this->user->twitch_id;
    }
}
