<?php

namespace App\Commands;

use App\Bots\BotContext;
use App\Exceptions\CommandException;
use App\Exceptions\NotConnected;
use App\Models\ChannelConnection;
use App\Twitch\Twitch;
use App\Twitch\TwitchUser;

/**
 * The channel that belongs to ?token=, and the {user} of the url or else who the bot says used the command.
 */
class CommandInput
{
    // Uses request() because Laravel can reuse a command, with an injected request that is no longer the current one.
    public function __construct(private Twitch $twitch) {}

    /**
     * The {channel} in the url is only there for the bots, the token decides which channel may be read
     */
    public function channel(): ChannelConnection
    {
        $token = request()->query('token');

        if (! is_string($token) || $token === '') {
            throw new NotConnected;
        }

        return ChannelConnection::with('user')
            ->where('token', $token)
            ->whereRelation('user', 'refresh_token', '!=', null)
            ->first() ?? throw new NotConnected;
    }

    public function user(): TwitchUser
    {
        $bot = BotContext::fromRequest(request());
        $name = $this->clean(request()->route('user'));

        if ($name === '') {
            if ($bot->user) {
                return $bot->user;
            }

            $name = $this->clean($bot->foreignName);
        }

        if ($name === '') {
            throw new CommandException('Error: User parameter missing.');
        }

        if ($bot->user && in_array($name, [$bot->user->login, $this->clean($bot->user->displayName)], true)) {
            return $bot->user;
        }

        if (! preg_match('/^[a-z0-9_]{1,25}$/D', $name)) {
            throw new CommandException('Error: Invalid user.');
        }

        return $this->twitch->findUser($name);
    }

    /**
     * Drops @, spaces and the invisible characters some chat clients add. Variables the bot didn't fill in, like
     * $(touser) or {user}, count as empty. Letters of other alphabets stay, so those names don't turn into someone else.
     */
    private function clean(?string $name): string
    {
        $name = urldecode((string) $name);

        if (preg_match('/[({]/', $name)) {
            return '';
        }

        return mb_strtolower(preg_replace('/[^\p{L}\p{N}_]+/u', '', $name) ?? '');
    }
}
