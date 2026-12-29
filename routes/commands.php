<?php

use App\Commands\FollowAge;
use App\Commands\RandomViewer;
use App\Commands\RecentFollower;
use Illuminate\Support\Facades\Route;

/*
 * Chat commands. A new command is a class in app/Commands that returns a string, and a line here.
 */

Route::prefix('twitch')->group(function () {
    Route::get('followage/{channel?}/{user?}', FollowAge::class);
    Route::get('randomviewer/{channel?}', RandomViewer::class);
    Route::get('recentfollower/{channel?}', RecentFollower::class);
});
