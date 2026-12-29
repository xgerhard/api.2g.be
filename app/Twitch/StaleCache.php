<?php

namespace App\Twitch;

use App\Exceptions\TwitchUnavailable;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/**
 * Unlike Cache::flexible() this only returns old data when Twitch fails, never just because it is faster.
 */
class StaleCache
{
    private const KEEP_STALE = 3600;

    /**
     * @param  int|Closure(mixed): int  $ttl  Seconds, or a function that picks them based on the value
     * @param  Closure(): mixed  $fetch  Must return scalars or arrays, the cache doesn't store objects
     */
    public static function remember(string $key, int|Closure $ttl, Closure $fetch): mixed
    {
        $entry = Cache::get($key);

        if (self::isFresh($entry)) {
            return $entry['value'];
        }

        try {
            return Cache::lock("lock:{$key}", 30)->block(8, function () use ($key, $ttl, $fetch) {
                // Another request may have filled it while we waited for the lock.
                $entry = Cache::get($key);

                if (self::isFresh($entry)) {
                    return $entry['value'];
                }

                $value = $fetch();
                $seconds = value($ttl, $value);
                Cache::put($key, ['value' => $value, 'fresh_until' => now()->timestamp + $seconds], $seconds + self::KEEP_STALE);

                return $value;
            });
        } catch (TwitchUnavailable|LockTimeoutException) {
            return $entry ? $entry['value'] : throw new TwitchUnavailable;
        }
    }

    private static function isFresh(?array $entry): bool
    {
        return $entry !== null && $entry['fresh_until'] > now()->timestamp;
    }
}
