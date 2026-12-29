<?php

namespace App\Twitch;

use App\Exceptions\AccessLost;
use App\Exceptions\TwitchUnavailable;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Everything on id.twitch.tv: logging in and keeping tokens alive.
 */
class TwitchAuth
{
    private const URL = 'https://id.twitch.tv/oauth2/';

    private const SCOPES = ['moderator:read:followers', 'moderator:read:chatters'];

    public function authorizeUrl(string $state, bool $asMod): string
    {
        return self::URL.'authorize?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.twitch.client_id'),
            'redirect_uri' => route('connect.callback'),
            'scope' => implode(' ', $asMod ? [...self::SCOPES, 'user:read:moderated_channels'] : self::SCOPES),
            'state' => $state,
            'force_verify' => 'true',
        ]);
    }

    /**
     * @return array{access_token: string, refresh_token: string, user_id: string, login: string}
     */
    public function exchangeCode(string $code): array
    {
        $tokens = $this->requestToken([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => route('connect.callback'),
        ]);

        if (! $tokens->successful()) {
            throw $this->unavailable($tokens);
        }

        $owner = $this->validateToken($tokens['access_token']);

        if (! $owner->successful()) {
            throw $this->unavailable($owner);
        }

        return [...$tokens->json(), ...$owner->json()];
    }

    /**
     * Get a new access token after Twitch rejected the current one
     *
     * @throws AccessLost if the user has to log in again
     */
    public function refresh(User $user, string $rejected): string
    {
        try {
            return Cache::lock("twitch:refresh:{$user->id}", 20)->block(8, function () use ($user, $rejected) {
                $user->refresh();

                // Another request already refreshed it while we waited for the lock.
                if ($user->access_token !== $rejected) {
                    return $user->access_token;
                }

                if ($user->refresh_token === null) {
                    throw new AccessLost;
                }

                $response = $this->requestToken([
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $user->refresh_token,
                ]);

                if ($this->isInvalidRefreshToken($response)) {
                    $user->update(['refresh_token' => null]);

                    throw new AccessLost;
                }

                if (! $response->successful()) {
                    throw $this->unavailable($response);
                }

                $user->update($response->json());

                return $user->access_token;
            });
        } catch (LockTimeoutException) {
            throw new TwitchUnavailable;
        }
    }

    /**
     * Twitch requires apps to do this hourly for every stored token
     *
     * @throws AccessLost if the user has to log in again
     */
    public function validate(User $user): void
    {
        if ($this->validateToken($user->access_token)->status() === 401) {
            $this->refresh($user, $user->access_token);
        }
    }

    public function revoke(User $user): void
    {
        $this->send(fn () => Http::asForm()->timeout(5)->post(self::URL.'revoke', [
            'client_id' => config('services.twitch.client_id'),
            'token' => $user->access_token,
        ]));
    }

    /**
     * Token of the app itself, enough for public data like looking up users
     */
    public function appToken(?string $rejected = null): string
    {
        $token = Cache::get('twitch:app-token');

        if ($token !== null && $token !== $rejected) {
            return $token;
        }

        $response = $this->requestToken(['grant_type' => 'client_credentials']);

        if (! $response->successful()) {
            throw $this->unavailable($response);
        }

        Cache::put('twitch:app-token', $response['access_token'], $response['expires_in'] - 60);

        return $response['access_token'];
    }

    /**
     * Only this error means the login is gone, a wrong client secret for example must not disconnect everyone
     */
    private function isInvalidRefreshToken(Response $response): bool
    {
        return in_array($response->status(), [400, 401], true)
            && strcasecmp((string) $response->json('message'), 'Invalid refresh token') === 0;
    }

    private function validateToken(string $token): Response
    {
        return $this->send(fn () => Http::withToken($token, 'OAuth')->timeout(5)->get(self::URL.'validate'));
    }

    private function requestToken(array $data): Response
    {
        return $this->send(fn () => Http::asForm()->timeout(5)->post(self::URL.'token', $data + [
            'client_id' => config('services.twitch.client_id'),
            'client_secret' => config('services.twitch.client_secret'),
        ]));
    }

    private function send(callable $request): Response
    {
        try {
            return $request();
        } catch (ConnectionException $e) {
            Log::warning('Twitch login server not reachable', ['error' => $e->getMessage()]);

            throw new TwitchUnavailable;
        }
    }

    private function unavailable(Response $response): TwitchUnavailable
    {
        Log::warning('Twitch login error', ['status' => $response->status(), 'message' => $response->json('message')]);

        return new TwitchUnavailable;
    }
}
