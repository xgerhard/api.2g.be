<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Sentry\Event;
use Sentry\Options;
use Sentry\SentrySdk;
use Sentry\Serializer\PayloadSerializer;
use Sentry\State\HubInterface;
use Tests\TestCase;

class SentryTest extends TestCase
{
    /** @var Event[] */
    private array $sent = [];

    protected function setUp(): void
    {
        // Has to be there while the app starts, otherwise Sentry doesn't collect the request.
        $_SERVER['SENTRY_LARAVEL_DSN'] = 'https://key@sentry.invalid/1';
        parent::setUp();

        $scrub = config('sentry.before_send');
        config(['sentry.before_send' => function (Event $event) use ($scrub) {
            $this->sent[] = $scrub($event);

            // Returning null keeps the event from being sent.
            return null;
        }]);
        $this->app->forgetInstance(HubInterface::class);
        SentrySdk::setCurrentHub($this->app->make(HubInterface::class));
    }

    protected function tearDown(): void
    {
        unset($_SERVER['SENTRY_LARAVEL_DSN']);
        parent::tearDown();
    }

    public function test_tokens_are_not_sent_and_repeated_errors_are_limited(): void
    {
        $token = str_repeat('aB3dE6gH', 4);
        Schema::drop('channel_connections');

        for ($i = 0; $i < 12; $i++) {
            Log::warning("Log line with {$token}");
            $this->withHeader('X-Test', $token)
                ->get("/twitch/followage/streamer/{$token}?format=days&code=abc&token={$token}")
                ->assertOk()
                ->assertContent('Error: Something went wrong, please try again later.');
        }

        $this->assertCount(10, $this->sent);

        $event = $this->sent[0];
        $url = $event->getRequest()['url'];
        $this->assertStringContainsString('/twitch/followage/streamer/[filtered]?format=days', $url);
        $this->assertStringNotContainsString('abc', $url);
        $this->assertStringContainsString('channel_connections', $event->getExceptions()[0]->getValue());
        $this->assertNotEmpty($event->getBreadcrumbs());
        $this->assertStringNotContainsString($token, (new PayloadSerializer(new Options))->serialize($event));
    }

    public function test_expected_chat_errors_are_not_reported(): void
    {
        $this->get('/twitch/followage/streamer/viewer')->assertOk();

        $this->assertSame([], $this->sent);
    }
}
