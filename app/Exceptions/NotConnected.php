<?php

namespace App\Exceptions;

use Illuminate\Support\Str;

/**
 * The same reply for a missing, wrong or expired token, so it doesn't tell which channels are connected.
 */
class NotConnected extends CommandException
{
    public function __construct()
    {
        parent::__construct('This command needs a new token. Streamer or mod: '.Str::after(route('connect'), '://'));
    }
}
