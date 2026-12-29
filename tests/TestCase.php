<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-29 12:00:00');
        Http::preventStrayRequests();
        config(['services.twitch' => ['client_id' => 'client', 'client_secret' => 'secret']]);
    }

    protected function connect(string $userId, string $broadcasterId = '100'): User
    {
        $user = User::create([
            'twitch_id' => $userId,
            'display_name' => "User{$userId}",
            'access_token' => "token-{$userId}",
            'refresh_token' => "refresh-{$userId}",
        ]);
        $user->connections()->forceCreate(['broadcaster_id' => $broadcasterId, 'broadcaster_name' => 'Streamer', 'token' => "bot-{$userId}"]);

        return $user;
    }

    /**
     * Fake the login server and user lookups (Streamer = 100, Viewer = 200), plus the given urls
     */
    protected function fakeTwitch(array $urls = []): void
    {
        Http::fake($urls + [
            'id.twitch.tv/oauth2/token' => Http::response(['access_token' => 'app-token', 'expires_in' => 5000]),
            'api.twitch.tv/helix/users?login=streamer' => Http::response(['data' => [['id' => '100', 'login' => 'streamer', 'display_name' => 'Streamer']]]),
            'api.twitch.tv/helix/users?login=viewer' => Http::response(['data' => [['id' => '200', 'login' => 'viewer', 'display_name' => 'Viewer']]]),
            'api.twitch.tv/helix/users*' => Http::response(['data' => []]),
        ]);
    }

    protected function follow(?string $date): array
    {
        return ['total' => 9, 'data' => $date ? [['user_id' => '200', 'user_name' => 'Viewer', 'followed_at' => $date]] : []];
    }
}
