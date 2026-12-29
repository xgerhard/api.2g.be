<?php

namespace App\Commands;

use App\Exceptions\CommandException;
use App\Twitch\Twitch;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * ?format= see FollowDateFormat, ?timezone=Europe/Amsterdam, ?notext to only return the date or duration
 */
class FollowAge
{
    public function __construct(private CommandInput $input, private Twitch $twitch) {}

    public function __invoke(Request $request): string
    {
        // Viewers can add their own ?format= through the username.
        if (substr_count(strtolower($request->server('QUERY_STRING', '')), 'format') > 1) {
            throw new CommandException('Error: Invalid request.');
        }

        $format = new FollowDateFormat($request->has('format') ? $request->query('format') : 'd-m-Y H:i:s');
        $timezone = $request->query('timezone');
        $timezone = in_array($timezone, timezone_identifiers_list(), true) ? $timezone : 'UTC';

        $channel = $this->input->channel();
        $user = $this->input->user();
        $textless = $request->has('notext') || $format->isNumber();

        if ($joke = config("jokes.follow_date.{$user->id}")) {
            return $textless ? $joke : "{$user->displayName} has been following {$channel->broadcaster_name} since {$joke}";
        }

        if ($user->id === $channel->broadcaster_id) {
            return "{$user->displayName} can't follow their own channel";
        }

        $followedAt = $this->twitch->followedAt($channel, $user);

        if (! $followedAt) {
            return "{$user->displayName} is not following {$channel->broadcaster_name}";
        }

        if ($joke = config("jokes.follow_format.{$user->id}")) {
            $format = new FollowDateFormat($joke);
        }

        $result = $format->apply($followedAt->setTimezone($timezone), CarbonImmutable::now($timezone));

        if ($textless) {
            return $result;
        }

        $not = in_array($user->id, config('jokes.never_following'), true) ? 'not ' : '';
        $word = $format->isDuration() ? 'for' : 'since';

        return "{$user->displayName} has {$not}been following {$channel->broadcaster_name} {$word} {$result}";
    }
}
