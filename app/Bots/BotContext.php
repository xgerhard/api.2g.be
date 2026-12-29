<?php

namespace App\Bots;

use App\Twitch\TwitchUser;
use Illuminate\Http\Request;
use xgerhard\nbheaders\NBHeaders;

/**
 * Who used the command, for bots that send this along. Saves looking up the user at Twitch.
 *
 * Anyone can send these headers. Only use them for the current request, never cache them or trust them as a login.
 */
readonly class BotContext
{
    /**
     * @param  string|null  $foreignName  Name of a caller from another platform, might be the same on Twitch
     */
    public function __construct(
        public ?TwitchUser $user = null,
        public ?string $foreignName = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $nightbot = new NBHeaders;

        if ($nightbot->hasNightbotHeaders()) {
            $user = $nightbot->getUser();

            return self::make($user?->provider, $user?->providerId, $user?->name, $user?->displayName);
        }

        return self::make(
            $request->header('x-fossabot-message-userprovider'),
            $request->header('x-fossabot-message-userproviderid'),
            $request->header('x-fossabot-message-userlogin'),
            $request->header('x-fossabot-message-userdisplayname'),
        );
    }

    private static function make(?string $provider, ?string $id, ?string $login, ?string $displayName): self
    {
        if ($provider !== 'twitch') {
            return new self(foreignName: $displayName);
        }

        if (! ctype_digit((string) $id) || ! preg_match('/^\w{1,25}$/D', (string) $login)) {
            return new self;
        }

        return new self(new TwitchUser($id, strtolower($login), $displayName ?: $login));
    }
}
