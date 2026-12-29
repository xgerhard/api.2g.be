<?php

namespace App\Commands;

use App\Twitch\Twitch;
use Illuminate\Http\Request;

/**
 * Never picks the streamer or known bots, ?exclude=name,name skips more
 */
class RandomViewer
{
    public function __construct(private CommandInput $input, private Twitch $twitch) {}

    public function __invoke(Request $request): string
    {
        $exclude = preg_split('/[\s,@]+/', strtolower($request->string('exclude')));

        $viewers = array_diff_key(
            $this->twitch->chatters($this->input->channel()),
            array_flip([...config('bots'), ...$exclude]),
        );

        return $viewers ? $viewers[array_rand($viewers)] : 'No viewers to pick';
    }
}
