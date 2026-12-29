<?php

namespace App\Commands;

use App\Twitch\Twitch;
use Illuminate\Http\Request;

/**
 * ?count=5 for the last 5 followers (max 25), ?x=50 for a random one of the last 50 (max 100)
 */
class RecentFollower
{
    public function __construct(private CommandInput $input, private Twitch $twitch) {}

    public function __invoke(Request $request): string
    {
        $followers = $this->twitch->recentFollowers($this->input->channel());

        if (! $followers) {
            return 'No followers to pick';
        }

        if ($request->has('x')) {
            $pool = array_slice($followers, 0, max(1, $request->integer('x')));

            return $pool[array_rand($pool)];
        }

        return implode(', ', array_slice($followers, 0, min(25, max(1, $request->integer('count')))));
    }
}
