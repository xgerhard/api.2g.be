<?php

namespace App\Http\Controllers;

use App\Exceptions\TwitchUnavailable;
use App\Models\ChannelConnection;
use App\Twitch\TwitchAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The channels a logged in user connected.
 */
class ChannelController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $connections = $user->connections()->get()->sortBy('broadcaster_name', SORT_NATURAL | SORT_FLAG_CASE);

        return view('channels', [
            'connections' => $connections,
            'available' => array_diff_key($request->session()->get('moderated', []), $connections->keyBy('broadcaster_id')->all()),
            'hasOwnChannel' => $connections->contains('broadcaster_id', $user->twitch_id),
        ]);
    }

    /**
     * Add channels, only from the list Twitch gave us at login
     */
    public function store(Request $request): RedirectResponse
    {
        $picked = $request->validate(['channels' => 'array', 'channels.*' => 'string'])['channels'] ?? [];
        $picked = array_intersect_key($request->session()->get('moderated', []), array_flip($picked));

        foreach ($picked as $id => $name) {
            $request->user()->connections()->updateOrCreate(['broadcaster_id' => (string) $id], ['broadcaster_name' => $name]);
        }

        return $this->back($picked ? 'Added: '.implode(', ', $picked).'.' : 'No channels selected.');
    }

    public function destroy(Request $request, int $connection): RedirectResponse
    {
        $connection = $request->user()->connections()->findOrFail($connection);
        $connection->delete();

        return $this->back("{$connection->broadcaster_name} is removed.");
    }

    /**
     * New token for one channel, commands with the old one stop working
     */
    public function resetToken(Request $request, int $connection): RedirectResponse
    {
        $connection = $request->user()->connections()->findOrFail($connection);
        $connection->forceFill(['token' => ChannelConnection::newToken()])->save();

        return $this->back("New token for {$connection->broadcaster_name}, get your commands again.");
    }

    /**
     * Remove the Twitch login and every channel
     */
    public function disconnect(Request $request, TwitchAuth $auth): RedirectResponse
    {
        $user = $request->user();

        try {
            $auth->revoke($user);
        } catch (TwitchUnavailable) {
            // Our copy of the token is deleted either way.
        }

        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('message', 'Disconnected, your Twitch login is removed.');
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('channels')->with('message', $message);
    }
}
