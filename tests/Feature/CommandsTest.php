<?php

namespace Tests\Feature;

use App\Commands\FollowDateFormat;
use App\Models\ChannelConnection;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CommandsTest extends TestCase
{
    private const NEEDS_TOKEN = 'This command is outdated. Streamer or mod: log in at api.2g.be/connect, then replace this command in your bot with the new one.';

    private const LOGIN_EXPIRED = 'The Twitch login for this command expired. Streamer or mod: log in again at api.2g.be/connect';

    private const FOLLOWERS = 'api.twitch.tv/helix/channels/followers*';

    private const CHATTERS = 'api.twitch.tv/helix/chat/chatters*';

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_NIGHTBOT_CHANNEL'], $_SERVER['HTTP_NIGHTBOT_USER']);
        parent::tearDown();
    }

    private function assertReply(string $url, string $expected, array $headers = [], string $token = 'bot-100'): void
    {
        $url .= (str_contains($url, '?') ? '&' : '?')."token={$token}";
        $response = $this->get($url, $headers)->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $this->assertSame($expected, $response->getContent());
    }

    private function sentTo(string $path): int
    {
        return Http::recorded(fn (Request $request) => str_contains($request->url(), $path))->count();
    }

    public function test_followage(): void
    {
        $this->connect('100');
        $this->fakeTwitch([self::FOLLOWERS => Http::response($this->follow('2026-12-27T11:00:00Z'))]);

        $this->assertReply('/twitch/followage/Streamer/Viewer?format=mwdhms', 'Viewer has been following Streamer for 2 days, 1 hour');
        $this->assertReply('/twitch/followage/streamer/%20@viewer', 'Viewer has been following Streamer since 27-12-2026 11:00:00');
        $this->assertReply('/twitch/followage/streamer/viewer%20%F3%A0%80%80?timezone=Europe/Amsterdam&notext', '27-12-2026 12:00:00');
        $this->assertReply('/twitch/followage/streamer/viewer?format=daysint', '2');

        $this->assertSame(1, $this->sentTo('followers'));
        $this->assertSame(1, $this->sentTo('helix/users'));
    }

    public function test_streamer_cannot_follow_their_own_channel(): void
    {
        $this->connect('100');
        $this->fakeTwitch();

        $this->assertReply('/twitch/followage/streamer/streamer', "Streamer can't follow their own channel");
        $this->assertSame(0, $this->sentTo('followers'));
    }

    public function test_not_following_is_only_cached_shortly(): void
    {
        $this->connect('100');
        $this->fakeTwitch([self::FOLLOWERS => Http::sequence()->push($this->follow(null))->push($this->follow('2026-12-29T12:00:30Z'))]);

        $this->assertReply('/twitch/followage/streamer/viewer', 'Viewer is not following Streamer');
        $this->travel(61)->seconds();
        $this->assertReply('/twitch/followage/streamer/viewer?format=ymwd', 'Viewer has been following Streamer for less than a day');
    }

    #[DataProvider('badInput')]
    public function test_bad_input(string $url, string $expected): void
    {
        $this->connect('100');
        $this->fakeTwitch();
        $this->assertReply($url, $expected);
    }

    public static function badInput(): array
    {
        return [
            ['/twitch/followage', 'Error: Channel parameter missing.'],
            ['/twitch/randomviewer', 'Error: Channel parameter missing.'],
            ['/twitch/randomviewer/%E6%97%A5%E6%9C%AC', 'Error: Invalid channel.'],
            ['/twitch/randomviewer/viewer', 'Error: This token is for another channel.'],
            ['/twitch/followage/streamer', 'Error: User parameter missing.'],
            ['/twitch/followage/streamer/$(touser)', 'Error: User parameter missing.'],
            ['/twitch/followage/{channel}/{user}', 'Error: Channel parameter missing.'],
            ['/twitch/followage/streamer/%E6%97%A5%E6%9C%AC', 'Error: Invalid user.'],
            ['/twitch/followage/streamer/abcdefghijklmnopqrstuvwxyz', 'Error: Invalid user.'],
            ['/twitch/followage/streamer/nobody', 'Error: User not found: nobody.'],
            ['/twitch/followage/streamer/viewer?format=', 'Error: Invalid date format.'],
            ['/twitch/followage/streamer/viewer?format=d?format=mwdhms', 'Error: Invalid request.'],
        ];
    }

    public function test_nightbot_headers_replace_user_lookups(): void
    {
        $_SERVER['HTTP_NIGHTBOT_CHANNEL'] = 'name=streamer&displayName=Streamer&provider=twitch&providerId=100';
        $_SERVER['HTTP_NIGHTBOT_USER'] = 'name=viewer&displayName=Viewer&provider=twitch&providerId=200&userLevel=everyone';
        $this->connect('100');
        $this->fakeTwitch([self::FOLLOWERS => Http::response($this->follow('2026-12-27T12:00:00Z'))]);

        $this->assertReply('/twitch/followage/streamer?format=days', 'Viewer has been following Streamer for 2 days');
        $this->assertReply('/twitch/followage/streamer/viewer?format=days', 'Viewer has been following Streamer for 2 days');
        $this->assertSame(0, $this->sentTo('helix/users'));

        // Someone else in the url must not become the caller.
        $this->assertReply('/twitch/followage/streamer/nobody', 'Error: User not found: nobody.');
    }

    public function test_fossabot_headers_replace_user_lookups(): void
    {
        $this->connect('100');
        $this->fakeTwitch([self::FOLLOWERS => Http::response($this->follow('2026-12-27T12:00:00Z'))]);

        $this->assertReply('/twitch/followage/streamer?format=days', '日本 has been following Streamer for 2 days', [
            'x-fossabot-message-userprovider' => 'twitch',
            'x-fossabot-message-userproviderid' => '200',
            'x-fossabot-message-userlogin' => 'viewer',
            'x-fossabot-message-userdisplayname' => '日本',
        ]);
        $this->assertSame(0, $this->sentTo('helix/users'));
    }

    public function test_only_looks_up_users_other_than_the_caller(): void
    {
        $this->connect('100');
        $this->fakeTwitch([self::FOLLOWERS => Http::response($this->follow('2026-12-27T12:00:00Z'))]);
        $caller = [
            'x-fossabot-message-userprovider' => 'twitch',
            'x-fossabot-message-userproviderid' => '999',
            'x-fossabot-message-userlogin' => 'caller',
            'x-fossabot-message-userdisplayname' => 'Caller',
        ];

        $this->assertReply('/twitch/followage/streamer/Caller?format=days', 'Caller has been following Streamer for 2 days', $caller);
        $this->assertSame(0, $this->sentTo('helix/users'));

        $this->assertReply('/twitch/followage/streamer/viewer?format=days', 'Viewer has been following Streamer for 2 days', $caller);
        $this->assertSame(1, $this->sentTo('helix/users'));
    }

    public function test_former_mod_is_not_reported_as_not_following(): void
    {
        $this->connect('300');
        $this->fakeTwitch([
            self::FOLLOWERS => Http::response($this->follow(null)),
            self::CHATTERS => Http::response(['message' => 'not a mod'], 403),
        ]);

        $this->assertReply('/twitch/followage/streamer/viewer', self::NEEDS_TOKEN, token: 'bot-300');
        $this->assertSame(0, ChannelConnection::count());
    }

    public function test_token_is_required_and_only_opens_its_own_channel(): void
    {
        $this->connect('100');
        $this->connect('700', '700')->connections()->update(['broadcaster_name' => 'Other']);
        $this->fakeTwitch([self::FOLLOWERS => fn (Request $request) => Http::response(['data' => [['user_name' => "Follower of {$request['broadcaster_id']}"]]])]);

        foreach (['', 'wrong', '%00', 'bot-10'] as $token) {
            $this->assertReply('/twitch/recentfollower/streamer', self::NEEDS_TOKEN, token: $token);
        }

        $this->assertSame(self::NEEDS_TOKEN, $this->get('/twitch/recentfollower/streamer')->getContent());
        $this->assertSame(self::NEEDS_TOKEN, $this->get('/twitch/recentfollower/streamer?token[]=bot-100')->getContent());
        Http::assertNothingSent();

        $this->assertReply('/twitch/recentfollower/streamer', 'Follower of 100');
        $this->assertReply('/twitch/recentfollower/other', 'Follower of 700', token: 'bot-700');
        $this->assertReply('/twitch/recentfollower/streamer', 'Error: This token is for another channel.', token: 'bot-700');
    }

    public function test_channel_can_be_renamed_and_is_only_looked_up_when_the_name_differs(): void
    {
        $user = $this->connect('100');
        $this->fakeTwitch([self::FOLLOWERS => Http::response(['data' => [['user_name' => 'New']]])]);

        $this->assertReply('/twitch/recentfollower/STREAMER', 'New');
        $this->assertSame(0, $this->sentTo('helix/users'));

        $user->connections()->update(['broadcaster_name' => 'OldName']);
        $this->assertReply('/twitch/recentfollower/streamer', 'New');
        $this->assertReply('/twitch/recentfollower/streamer', 'New');
        $this->assertSame(1, $this->sentTo('helix/users'));
    }

    public function test_former_mod_cannot_read_data_cached_for_the_streamer(): void
    {
        $this->connect('100');
        $this->connect('300');
        $this->fakeTwitch([self::CHATTERS => fn (Request $request) => $request['moderator_id'] === '300'
            ? Http::response([], 403)
            : Http::response(['data' => [['user_id' => '200', 'user_login' => 'viewer', 'user_name' => 'Viewer']], 'pagination' => []]),
        ]);

        $this->assertReply('/twitch/randomviewer/streamer', 'Viewer');
        $this->assertReply('/twitch/randomviewer/streamer', self::NEEDS_TOKEN, token: 'bot-300');
        $this->assertSame(['bot-100'], ChannelConnection::pluck('token')->all());
    }

    public function test_random_viewer_skips_bots_and_excluded(): void
    {
        $this->connect('100');
        $chatter = fn (string $name) => ['user_id' => '1', 'user_login' => strtolower($name), 'user_name' => $name];
        $this->fakeTwitch([self::CHATTERS => Http::response([
            'data' => array_map($chatter, ['Nightbot', 'Streamer', 'MyBot', '12345']),
            'pagination' => ['cursor' => 'next'],
        ])]);

        foreach (range(1, 20) as $ignored) {
            $this->assertReply('/twitch/randomviewer/streamer?exclude=mybot,%2012345', 'Streamer');
        }

        $this->assertReply('/twitch/randomviewer/streamer?exclude=mybot,12345,streamer', 'No viewers to pick');
        $this->assertSame(1, $this->sentTo('chatters'));
    }

    public function test_recent_follower(): void
    {
        $this->connect('100');
        $this->fakeTwitch([self::FOLLOWERS => Http::response(['data' => [['user_name' => 'New'], ['user_name' => 'Older'], ['user_name' => 'Oldest']]])]);

        $this->assertReply('/twitch/recentfollower/streamer', 'New');
        $this->assertReply('/twitch/recentfollower/streamer?count=2', 'New, Older');
        $this->assertReply('/twitch/recentfollower/streamer?x=1', 'New');
        $this->assertContains($this->get('/twitch/recentfollower/streamer?x=2&token=bot-100')->getContent(), ['New', 'Older']);
        $this->assertSame(1, $this->sentTo('followers'));
    }

    public function test_old_data_is_used_when_twitch_fails(): void
    {
        $this->connect('100');
        $this->fakeTwitch([self::FOLLOWERS => Http::sequence()->push(['data' => [['user_name' => 'New']]])->push([], 429)->push([], 500)]);

        $this->assertReply('/twitch/recentfollower/streamer', 'New');
        $this->travel(2)->minutes();
        $this->assertReply('/twitch/recentfollower/streamer', 'New');
        $this->travel(2)->hours();
        $this->assertReply('/twitch/recentfollower/streamer', 'Error: Twitch error, please try again later.');
    }

    public function test_expired_token_is_refreshed(): void
    {
        $user = $this->connect('100');
        $this->fakeTwitch([
            'id.twitch.tv/oauth2/token' => fn (Request $request) => $request['grant_type'] === 'refresh_token'
                ? Http::response(['access_token' => 'new', 'refresh_token' => 'new-refresh', 'expires_in' => 5000])
                : Http::response(['access_token' => 'app-token', 'expires_in' => 5000]),
            self::FOLLOWERS => fn (Request $request) => $request->hasHeader('Authorization', 'Bearer new')
                ? Http::response(['data' => [['user_name' => 'New']]])
                : Http::response([], 401),
        ]);

        $this->assertReply('/twitch/recentfollower/streamer', 'New');
        $this->assertSame(['new', 'new-refresh'], [$user->refresh()->access_token, $user->refresh_token]);
    }

    public function test_revoked_login_asks_to_reconnect_but_keeps_the_channels(): void
    {
        $user = $this->connect('100');
        $this->fakeTwitch([
            'id.twitch.tv/oauth2/token' => fn (Request $request) => $request['grant_type'] === 'refresh_token'
                ? Http::response(['status' => 400, 'message' => 'Invalid refresh token'], 400)
                : Http::response(['access_token' => 'app-token', 'expires_in' => 5000]),
            self::FOLLOWERS => Http::response([], 401),
        ]);

        $this->assertReply('/twitch/recentfollower/streamer', self::LOGIN_EXPIRED);
        $this->assertNull($user->refresh()->refresh_token);
        $this->assertReply('/twitch/recentfollower/streamer', self::LOGIN_EXPIRED);
        $this->assertSame(1, $user->connections()->count());
    }

    public function test_unexpected_errors_get_a_chat_reply_without_details(): void
    {
        config(['app.debug' => true]);
        $this->connect('100');
        $this->fakeTwitch([self::FOLLOWERS => fn () => throw new \RuntimeException('secret detail')]);

        $this->assertReply('/twitch/recentfollower/streamer', 'Error: Something went wrong, please try again later.');
    }

    public function test_formats_on_the_homepage_are_real(): void
    {
        $this->travelTo('2026-12-29 12:00:00');

        foreach (config('commands.followage.options.format.values') as $format => $example) {
            $this->assertSame($example, new FollowDateFormat($format)->apply(CarbonImmutable::parse('2024-10-15 10:30:05'), CarbonImmutable::now()));
        }
    }

    public function test_removed_endpoints_are_gone(): void
    {
        $this->get('/games/apex')->assertNotFound();
        $this->get('/twitch/clip/x')->assertNotFound();
    }
}
