<?php

namespace App\Exceptions;

use Sentry\Breadcrumb;
use Sentry\Event;

/**
 * Keeps tokens out of Sentry. They are in urls, but also in the message of a failed query and in function arguments.
 */
class SentryScrubber
{
    public static function scrub(Event $event): Event
    {
        $event->setRequest(self::clean($event->getRequest()));

        foreach ($event->getExceptions() as $exception) {
            $exception->setValue(self::clean($exception->getValue()));

            foreach ($exception->getStacktrace()?->getFrames() ?? [] as $frame) {
                $frame->setVars([]);
            }
        }

        $event->setBreadcrumb(array_map(fn (Breadcrumb $crumb) => new Breadcrumb(
            $crumb->getLevel(),
            $crumb->getType(),
            $crumb->getCategory(),
            self::clean($crumb->getMessage()),
            self::clean($crumb->getMetadata()),
            $crumb->getTimestamp(),
        ), $event->getBreadcrumbs()));

        return $event;
    }

    /**
     * Bot tokens, Twitch tokens and session ids are all 30 or more letters and digits in a row
     */
    private static function clean(mixed $value): mixed
    {
        return match (true) {
            is_array($value) => array_map(self::clean(...), $value),
            is_string($value) => preg_replace('/[a-z0-9]{30,}/i', '[filtered]', $value),
            default => $value,
        };
    }
}
