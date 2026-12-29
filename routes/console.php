<?php

use App\Exceptions\AccessLost;
use App\Exceptions\TwitchUnavailable;
use App\Models\User;
use App\Twitch\TwitchAuth;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('twitch:validate-tokens', function (TwitchAuth $auth) {
    User::whereNotNull('refresh_token')->lazyById()->each(function (User $user) use ($auth) {
        try {
            $auth->validate($user);
        } catch (AccessLost) {
            $this->info("{$user->display_name} has to log in again");
        } catch (TwitchUnavailable) {
            // Next hour is fine, commands refresh the token themselves when needed.
        }
    });
})->purpose('Check all Twitch logins, Twitch requires this every hour');

Schedule::command('twitch:validate-tokens')->hourly();

// The database cache only deletes expired rows when they are read again.
Schedule::call(fn () => DB::table('cache')->where('expiration', '<', now()->timestamp)->delete())->daily()->name('prune-cache');
