<?php

namespace App\Http\Controllers;

use App\Exceptions\AccessLost;
use App\Exceptions\CommandException;
use App\Models\User;
use App\Twitch\Twitch;
use App\Twitch\TwitchAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Log in with Twitch. Streamers connect their own channel right away, mods pick theirs on the next page.
 */
class ConnectController extends Controller
{
    public function __construct(private TwitchAuth $auth, private Twitch $twitch) {}

    public function redirect(Request $request): RedirectResponse
    {
        $login = ['state' => Str::random(40), 'mod' => $request->boolean('mod')];
        $request->session()->put('login', $login);

        return redirect()->away($this->auth->authorizeUrl($login['state'], $login['mod']));
    }

    public function callback(Request $request): RedirectResponse
    {
        $login = $request->session()->pull('login');

        if (! $login || ! hash_equals($login['state'], (string) $request->string('state'))) {
            return $this->back('That login link expired, please try again.');
        }

        if (! $request->filled('code')) {
            return $this->back('Twitch login was cancelled.');
        }

        try {
            $tokens = $this->auth->exchangeCode((string) $request->string('code'));
            $user = User::updateOrCreate(['twitch_id' => $tokens['user_id']], [
                'display_name' => $this->twitch->findUser($tokens['login'])->displayName,
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'],
            ]);
            $moderated = $login['mod'] ? $this->twitch->moderatedChannels($user) : [];
        } catch (CommandException|AccessLost) {
            return $this->back('Twitch login failed, please try again.');
        }

        Auth::login($user);
        $request->session()->put('moderated', $moderated);

        if (! $login['mod']) {
            $user->connections()->updateOrCreate(['broadcaster_id' => $user->twitch_id], ['broadcaster_name' => $user->display_name]);
        }

        return redirect()->route('channels')->with('message', match (true) {
            ! $login['mod'] => 'Your channel is connected.',
            $moderated !== [] => 'Logged in, now pick your channels.',
            default => "You don't moderate any channels.",
        });
    }

    /**
     * Only ends the browser session, channels and tokens keep working
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('message', 'Logged out.');
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('connect')->with('message', $message);
    }
}
