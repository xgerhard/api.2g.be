<?php

// Endpoints shown on the homepage. The urls per bot are what comes after the site url, without the token.
return [

    'followage' => [
        'title' => 'Follow age',
        'description' => 'How long someone has been following the channel.',
        'options' => [
            'format' => [
                'description' => 'How the follow date or duration is shown. Without it you get the date and time, like 15-10-2024 10:30:05. Pick one of these, or use your own PHP date format such as d-m-Y. The ready-made command already has format=mwdhms, so change that one instead of adding a second.',
                'example' => 'format=days',
                'values' => [
                    'mwdhms' => '2 years, 2 months, 2 weeks, 1 hour, 29 minutes, 55 seconds',
                    'ymwd' => '2 years, 2 months, 2 weeks',
                    'monthday' => '26 months, 14 days',
                    'months' => '26 months',
                    'monthsint' => '26',
                    'days' => '805 days',
                    'daysint' => '805',
                    'datewd' => '2024-10-15 (115 Weeks, 1 Day)',
                    'dmy' => '15-10-2024',
                    'mdy' => '10-15-2024',
                    'dfy' => 'October 15, 2024',
                    'ljsfy' => 'Tuesday 15th of October 2024',
                    'mdygia' => '10-15-2024, 10:30 AM',
                ],
            ],
            'timezone' => [
                'description' => 'Timezone for the follow date, as a name from the tz database. Without it, or with an unknown name, it is UTC.',
                'example' => 'timezone=Europe/Amsterdam',
            ],
            'notext' => [
                'description' => 'Only returns the date or duration, without "Viewer has been following Streamer for". Handy if you write your own text around it. Needs no value.',
                'example' => 'notext',
            ],
        ],
        'nightbot' => 'twitch/followage/$(channel)/$(touser)?format=mwdhms',
        'fossabot' => 'twitch/followage/$(channel)/$(user.login)?format=mwdhms',
        'other' => 'twitch/followage/{channel}/{user}?format=mwdhms',
    ],

    'randomviewer' => [
        'title' => 'Random viewer',
        'description' => 'Picks someone from chat, known bots are skipped.',
        'note' => 'Only picks from the first 1000 people in chat.',
        'options' => [
            'exclude' => [
                'description' => 'Usernames that should never be picked, separated by commas. For example the streamer or your own bot.',
                'example' => 'exclude=streamer,mybot',
            ],
        ],
        'nightbot' => 'twitch/randomviewer/$(channel)',
        'fossabot' => 'twitch/randomviewer/$(channel)',
        'other' => 'twitch/randomviewer/{channel}',
    ],

    'recentfollower' => [
        'title' => 'Latest follower',
        'description' => 'The newest follower, the last few, or a random recent one.',
        'options' => [
            'count' => [
                'description' => 'How many of the newest followers to show, separated by commas. From 1 to 25, without it you get 1.',
                'example' => 'count=5',
            ],
            'x' => [
                'description' => 'Picks one random follower from the newest ones, this is how many to pick from. From 1 to 100. If you use both, count is ignored.',
                'example' => 'x=50',
            ],
        ],
        'nightbot' => 'twitch/recentfollower/$(channel)',
        'fossabot' => 'twitch/recentfollower/$(channel)',
        'other' => 'twitch/recentfollower/{channel}',
    ],

];
