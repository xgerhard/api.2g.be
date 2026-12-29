<?php

namespace App\Twitch;

use App\Exceptions\AccessLost;
use App\Exceptions\TwitchUnavailable;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Plain Twitch API client, new endpoints only need a method in Twitch.
 */
class Helix
{
    public function __construct(private TwitchAuth $auth) {}

    /**
     * @param  User|null  $user  Whose token to use, null for the token of the app
     *
     * @throws AccessLost
     * @throws TwitchUnavailable
     */
    public function get(string $path, array $query, ?User $user = null): array
    {
        $token = $user ? $user->access_token : $this->auth->appToken();
        $response = $this->send($token, $path, $query);

        if ($response->status() === 401) {
            $token = $user ? $this->auth->refresh($user, $token) : $this->auth->appToken($token);
            $response = $this->send($token, $path, $query);
        }

        if ($user && in_array($response->status(), [401, 403], true)) {
            throw new AccessLost;
        }

        if (! $response->successful()) {
            Log::warning('Twitch API error', ['path' => $path, 'status' => $response->status(), 'message' => $response->json('message')]);

            throw new TwitchUnavailable;
        }

        return $response->json();
    }

    private function send(string $token, string $path, array $query): Response
    {
        try {
            return Http::withToken($token)
                ->withHeader('Client-Id', config('services.twitch.client_id'))
                ->timeout(5)
                ->get("https://api.twitch.tv/helix/{$path}", $query);
        } catch (ConnectionException $e) {
            Log::warning('Twitch API not reachable', ['path' => $path, 'error' => $e->getMessage()]);

            throw new TwitchUnavailable;
        }
    }
}
