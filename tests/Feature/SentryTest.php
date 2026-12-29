<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Sentry\Event;
use Sentry\Options;
use Sentry\SentrySdk;
use Sentry\Serializer\PayloadSerializer;
use Sentry\State\HubInterface;
use Tests\TestCase;

class SentryTest extends TestCase
{
    /** @var string[] */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();

        $scrub = config('sentry.before_send');
        config([
            'sentry.dsn' => 'https://key@sentry.invalid/1',
            // Returning null keeps the event from being sent.
            'sentry.before_send' => function (Event $event) use ($scrub) {
                $this->sent[] = (new PayloadSerializer(new Options))->serialize($scrub($event));

                return null;
            },
        ]);
        $this->app->forgetInstance(HubInterface::class);
        SentrySdk::setCurrentHub($this->app->make(HubInterface::class));
    }

    public function test_tokens_are_not_sent_and_repeated_errors_are_limited(): void
    {
        $token = str_repeat('aB3dE6gH', 4);
        Schema::drop('channel_connections');

        for ($i = 0; $i < 12; $i++) {
            $this->get("/twitch/followage/streamer/viewer?format=days&token={$token}")
                ->assertOk()
                ->assertContent('Error: Something went wrong, please try again later.');
        }

        $this->assertCount(10, $this->sent);
        $this->assertStringContainsString('QueryException', $this->sent[0]);
        $this->assertStringContainsString('format=days', $this->sent[0]);
        $this->assertStringContainsString('[filtered]', $this->sent[0]);
        $this->assertStringNotContainsString($token, implode($this->sent));
    }

    public function test_expected_chat_errors_are_not_reported(): void
    {
        $this->get('/twitch/followage/streamer/viewer')->assertOk();

        $this->assertSame([], $this->sent);
    }
}
