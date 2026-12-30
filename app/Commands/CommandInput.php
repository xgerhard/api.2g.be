<?php

namespace App\Commands;

use App\Bots\BotContext;
use App\Exceptions\CommandException;
use App\Exceptions\LoginExpired;
use App\Exceptions\NotConnected;
use App\Models\ChannelConnection;
use App\Twitch\Twitch;
use App\Twitch\TwitchUser;

/**
 * The {channel} of the url, which has to match ?token=, and the {user} of the url or else who the bot says used the command.
 */
class CommandInput
{
    // Uses request() because Laravel can reuse a command, with an injected request that is no longer the current one.
    public function __construct(private Twitch $twitch) {}

    /**
     * The token decides which channel may be read, the {channel} in the url has to be the same one
     */
    public function channel(): ChannelConnection
    {
        $token = request()->query('token');

        if (! is_string($token) || $token === '') {
            throw new NotConnected;
        }

        $connection = ChannelConnection::with('user')
            ->where('token', $token)
            ->first() ?? throw new NotConnected;

        if ($connection->user->refresh_token === null) {
            throw new LoginExpired;
        }

        $name = $this->clean(request()->route('channel'));

        if ($name === '') {
            throw new CommandException('Error: Channel parameter missing.');
        }

        // Another name can still be the same channel, after a rename or if the display name isn't the login.
        if ($name !== $this->clean($connection->broadcaster_name) && $this->find($name, 'channel')->id !== $connection->broadcaster_id) {
            throw new CommandException('Error: This token is for another channel.');
        }

        return $connection;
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

        return $this->find($name, 'user');
    }

    private function find(string $name, string $parameter): TwitchUser
    {
        if (! preg_match('/^[a-z0-9_]{1,25}$/D', $name)) {
            throw new CommandException("Error: Invalid {$parameter}.");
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
