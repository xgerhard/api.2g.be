<?php

namespace Tests\Feature;

use App\Models\ChannelConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConnectTest extends TestCase
{
    private function login(string $query = ''): void
    {
        $this->fakeTwitch([
            'id.twitch.tv/oauth2/token' => Http::response(['access_token' => 'access', 'refresh_token' => 'refresh', 'expires_in' => 5000]),
            'id.twitch.tv/oauth2/validate' => Http::response(['user_id' => '100', 'login' => 'streamer']),
            'id.twitch.tv/oauth2/revoke' => Http::response(),
            'api.twitch.tv/helix/moderation/channels*' => Http::response(['data' => [
                ['broadcaster_id' => '500', 'broadcaster_name' => 'Five'],
                ['broadcaster_id' => '600', 'broadcaster_name' => 'Six'],
            ]]),
        ]);

        $location = $this->get("/connect/twitch{$query}")->assertRedirect()->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY), $params);
        $this->assertSame($query !== '', str_contains($params['scope'], 'user:read:moderated_channels'));
        $this->get("/connect/twitch/callback?code=abc&state={$params['state']}")->assertRedirect('/channels');
    }

    public function test_streamer_connects_and_disconnects(): void
    {
        $this->get('/')->assertOk()->assertSee('href="https://api.2g.be/connect"', false)->assertDontSee('Get command')->assertSee('first 1000 people in chat');
        $this->get('/connect')->assertOk()->assertSee('Log in as mod')->assertSee('href="https://api.2g.be/connect"  aria-current="page"', false);
        $this->login();

        $this->assertAuthenticated();
        $this->assertDatabaseHas('channel_connections', ['broadcaster_id' => '100', 'broadcaster_name' => 'Streamer']);
        $this->assertStringNotContainsString('refresh', DB::table('users')->value('refresh_token'));
        $this->get('/channels')->assertOk()->assertSee('data-confirm="Remove Streamer?', false)->assertSee('data-confirm="Get a new token for Streamer?', false);
        $this->get('/')->assertOk()->assertSee('Get command')->assertSee(ChannelConnection::value('token'));

        $this->delete('/channels')->assertRedirect('/');
        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
        $this->assertDatabaseEmpty('channel_connections');
    }

    public function test_mod_can_only_add_channels_they_moderate(): void
    {
        $this->login('?mod=1');
        $this->assertDatabaseEmpty('channel_connections');
        $this->get('/')->assertSee('Pick a channel first');
        $this->get('/channels')->assertSee('value="500"', false)->assertSee('Connect my own channel')->assertSee('value="600"', false);

        $this->post('/channels', ['channels' => ['500', '999']])->assertRedirect('/channels');
        $this->assertSame(['500'], ChannelConnection::pluck('broadcaster_id')->all());
        $this->get('/channels')->assertDontSee('value="500"', false)->assertSee('value="600"', false);

        $this->post('/channels', ['channels' => ['600']]);
        $this->assertDatabaseCount('channel_connections', 2);
    }

    public function test_channels_can_only_be_removed_by_their_owner(): void
    {
        $other = $this->connect('900', '900')->connections()->first();
        $this->login();

        $this->delete("/channels/{$other->id}")->assertNotFound();
        $this->delete('/channels/'.ChannelConnection::firstWhere('broadcaster_id', '100')->id)->assertRedirect('/channels');
        $this->assertSame(['900'], ChannelConnection::pluck('broadcaster_id')->all());
    }

    public function test_token_survives_a_new_login_and_can_be_reset_by_its_owner_only(): void
    {
        $other = $this->connect('900', '900')->connections()->first();
        $this->login();
        $connection = ChannelConnection::firstWhere('broadcaster_id', '100');
        $this->login();
        $this->assertSame($connection->token, $connection->fresh()->token);

        $this->post("/channels/{$connection->id}/token")->assertRedirect('/channels');
        $this->assertNotSame($connection->token, $connection->fresh()->token);

        $this->post("/channels/{$other->id}/token")->assertNotFound();
        $this->assertSame('bot-900', $other->fresh()->token);
    }

    public function test_login_needs_the_state_from_this_session(): void
    {
        $this->get('/connect/twitch/callback?code=abc&state=')->assertRedirect('/connect');
        $this->get('/connect/twitch');
        $this->get('/connect/twitch/callback?code=abc&state=wrong')->assertRedirect('/connect');

        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_logout_keeps_the_channels(): void
    {
        $this->login();
        $this->get('/')->assertSee('Log out');

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->assertDatabaseCount('channel_connections', 1);
        $this->get('/')->assertDontSee('Log out');
    }

    public function test_guests_cannot_change_connections(): void
    {
        $this->get('/channels')->assertRedirect('/connect');
        $this->post('/channels')->assertRedirect('/connect');
        $this->delete('/channels')->assertRedirect('/connect');
    }

    public function test_hourly_validation_marks_revoked_logins(): void
    {
        $this->connect('100');
        $this->connect('200');
        Http::fake([
            'id.twitch.tv/oauth2/validate' => fn ($request) => Http::response([], $request->hasHeader('Authorization', 'OAuth token-100') ? 401 : 200),
            'id.twitch.tv/oauth2/token' => Http::response(['message' => 'Invalid refresh token'], 400),
        ]);

        $this->artisan('twitch:validate-tokens')->assertSuccessful();
        $this->assertSame(['200'], User::whereNotNull('refresh_token')->pluck('twitch_id')->all());
    }
}
