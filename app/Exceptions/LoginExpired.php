<?php

namespace App\Exceptions;

use Illuminate\Support\Str;

/**
 * The token is right but Twitch no longer accepts the login behind it. Only shown to who has the token.
 */
class LoginExpired extends CommandException
{
    public function __construct()
    {
        parent::__construct('The Twitch login for this command expired. Streamer or mod: log in again at '.Str::after(route('connect'), '://'));
    }
}
