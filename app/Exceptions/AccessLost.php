<?php

namespace App\Exceptions;

use Exception;

/**
 * Twitch refuses this user's token for this channel: login revoked, or no longer a mod.
 */
class AccessLost extends Exception {}
