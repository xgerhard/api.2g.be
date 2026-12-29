<?php

namespace App\Twitch;

use App\Exceptions\AccessLost;
use App\Exceptions\CommandException;
use App\Exceptions\NotConnected;
use App\Exceptions\TwitchUnavailable;
use App\Models\ChannelConnection;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The Twitch data commands can use. Handles caching and lost access.
 */
class Twitch
{
    public function __construct(private Helix $helix) {}

    public function findUser(string $login): TwitchUser
    {
        $user = StaleCache::remember(
            "twitch:user:{$login}",
            fn (?array $user) => $user ? 86400 : 60,
            fn () => $this->helix->get('users', ['login' => $login])['data'][0] ?? null,
        );

        if (! $user) {
            throw new CommandException("Error: User not found: {$login}.");
        }

        return new TwitchUser($user['id'], $user['login'], $user['display_name']);
    }

    /**
     * When the user followed the channel, null if they don't
     */
    public function followedAt(ChannelConnection $channel, TwitchUser $user): ?CarbonImmutable
    {
        $followedAt = $this->read($channel, "follow:{$user->id}", fn (?string $date) => $date ? 3600 : 60,
            fn () => $this->followers($channel, ['user_id' => $user->id])[0]['followed_at'] ?? null,
        );

        return $followedAt ? CarbonImmutable::parse($followedAt) : null;
    }

    /**
     * Display names of the last 100 followers, newest first
     *
     * @return string[]
     */
    public function recentFollowers(ChannelConnection $channel): array
    {
        return $this->read($channel, 'recent-followers', 60,
            fn () => array_column($this->followers($channel, ['first' => 100]), 'user_name'),
        );
    }

    /**
     * Everyone connected to the chat except the streamer, also if they aren't talking
     *
     * @return array<string, string> login => display name
     */
    public function chatters(ChannelConnection $channel): array
    {
        // shortcut: first 10,000 chatters, more pages take longer than bots wait. Fill the cache from a job if that matters.
        return $this->read($channel, 'chatters', 60, fn () => array_column(
            array_filter($this->pages('chat/chatters', [
                'broadcaster_id' => $channel->broadcaster_id,
                'moderator_id' => $channel->user->twitch_id,
                'first' => 1000,
            ], $channel->user), fn (array $chatter) => $chatter['user_id'] !== $channel->broadcaster_id),
            'user_name',
            'user_login',
        ));
    }

    /**
     * @return array<string, string> broadcaster id => display name
     */
    public function moderatedChannels(User $user): array
    {
        return array_column(
            $this->pages('moderation/channels', ['user_id' => $user->twitch_id, 'first' => 100], $user),
            'broadcaster_name',
            'broadcaster_id',
        );
    }

    /**
     * Get channel data, cached per connection so a former mod can't read what the streamer's login fetched
     */
    private function read(ChannelConnection $channel, string $key, int|Closure $ttl, Closure $fetch): mixed
    {
        return StaleCache::remember("twitch:connection:{$channel->id}:{$key}", $ttl, function () use ($channel, $fetch) {
            try {
                return $fetch();
            } catch (AccessLost) {
                // The login itself still works, so this user is no longer a mod here.
                if ($channel->user->refresh_token !== null && ! $channel->isOwner()) {
                    $channel->delete();
                }

                throw new NotConnected;
            }
        });
    }

    private function followers(ChannelConnection $channel, array $query): array
    {
        $followers = $this->helix->get('channels/followers', ['broadcaster_id' => $channel->broadcaster_id] + $query, $channel->user)['data'];

        // Twitch also returns an empty list to former mods, the chatters endpoint does give them an error.
        if (! $followers && ! $channel->isOwner()) {
            $this->helix->get('chat/chatters', [
                'broadcaster_id' => $channel->broadcaster_id,
                'moderator_id' => $channel->user->twitch_id,
                'first' => 1,
            ], $channel->user);
        }

        return $followers;
    }

    private function pages(string $path, array $query, User $user): array
    {
        $items = [];

        for ($page = 0; $page < 10; $page++) {
            try {
                $response = $this->helix->get($path, $query, $user);
            } catch (TwitchUnavailable $e) {
                // Cursors expire when people leave the chat, what we have so far is good enough.
                if ($page > 0) {
                    break;
                }

                throw $e;
            }

            array_push($items, ...$response['data']);
            $query['after'] = $response['pagination']['cursor'] ?? null;

            if (! $query['after']) {
                break;
            }
        }

        return $items;
    }
}
