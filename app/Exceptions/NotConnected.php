<?php

namespace App\Exceptions;

use Illuminate\Support\Str;

/**
 * The same reply for a missing or wrong token, so it doesn't tell which channels are connected.
 */
class NotConnected extends CommandException
{
    public function __construct()
    {
        parent::__construct('This command is outdated. Streamer or mod: log in at '.Str::after(route('connect'), '://').', then replace this command in your bot with the new one.');
    }
}
