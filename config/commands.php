<?php

// Endpoints shown on the homepage. The urls per bot are what comes after the site url, without the token.
return [

    'followage' => [
        'title' => 'Follow age',
        'description' => 'How long someone has been following the channel.',
        'options' => ['format' => 'mwdhms, days, dmy, ...', 'timezone' => 'Europe/Amsterdam', 'notext' => 'only the date or duration'],
        'nightbot' => 'twitch/followage/$(channel)/$(touser)?format=mwdhms',
        'fossabot' => 'twitch/followage/$(channel)/$(user.login)?format=mwdhms',
        'other' => 'twitch/followage/{channel}/{user}?format=mwdhms',
    ],

    'randomviewer' => [
        'title' => 'Random viewer',
        'description' => 'Picks someone from chat, known bots are skipped.',
        'note' => 'Only picks from the first 1000 people in chat.',
        'options' => ['exclude' => 'name,name'],
        'nightbot' => 'twitch/randomviewer/$(channel)',
        'fossabot' => 'twitch/randomviewer/$(channel)',
        'other' => 'twitch/randomviewer/{channel}',
    ],

    'recentfollower' => [
        'title' => 'Latest follower',
        'description' => 'The newest follower, the last few, or a random recent one.',
        'options' => ['count' => 'the last 1 to 25', 'x' => 'a random one of the last 1 to 100'],
        'nightbot' => 'twitch/recentfollower/$(channel)',
        'fossabot' => 'twitch/recentfollower/$(channel)',
        'other' => 'twitch/recentfollower/{channel}',
    ],

];
