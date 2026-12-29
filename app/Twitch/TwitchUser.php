<?php

namespace App\Twitch;

readonly class TwitchUser
{
    public function __construct(
        public string $id,
        public string $login,
        public string $displayName,
    ) {}
}
