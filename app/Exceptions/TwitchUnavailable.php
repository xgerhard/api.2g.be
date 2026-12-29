<?php

namespace App\Exceptions;

/**
 * Temporary problem (timeout, rate limit, Twitch error), older cached data may be used instead.
 */
class TwitchUnavailable extends CommandException
{
    public function __construct()
    {
        parent::__construct('Error: Twitch error, please try again later.');
    }
}
