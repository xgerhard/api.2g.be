<?php

namespace App\Commands;

use App\Exceptions\CommandException;
use Carbon\CarbonImmutable;

class FollowDateFormat
{
    private const DATES = [
        'dmy' => 'd-m-Y',
        'mdy' => 'm-d-Y',
        'dfy' => 'F j, Y',
        'ljsfy' => 'l jS \of F Y',
        'mdygia' => 'm-d-Y, g:i A',
    ];

    private const DURATIONS = ['ymwdhis', 'mwdhms', 'ymwd', 'monthday', 'months', 'monthsint', 'days', 'daysint'];

    private string $format;

    /**
     * @param  mixed  $format  One of the names above, datewd, or a PHP date format
     */
    public function __construct(mixed $format)
    {
        if (! is_string($format)) {
            throw new CommandException('Error: Invalid date format.');
        }

        $this->format = self::DATES[$format]
            ?? ($this->isKnown($format) ? $format : $this->sanitize($format));
    }

    public function isDuration(): bool
    {
        return in_array($this->format, self::DURATIONS, true);
    }

    public function isNumber(): bool
    {
        return in_array($this->format, ['monthsint', 'daysint'], true);
    }

    public function apply(CarbonImmutable $from, CarbonImmutable $now): string
    {
        return match ($this->format) {
            'ymwdhis', 'mwdhms' => $this->duration($from, $now, ['year', 'month', 'week', 'day', 'hour', 'minute', 'second']),
            'ymwd' => $this->duration($from, $now, ['year', 'month', 'week', 'day']),
            'monthday' => $this->monthsAndDays($from, $now),
            'months' => $this->count((int) $from->diffInMonths($now), 'month'),
            'monthsint' => (string) (int) $from->diffInMonths($now),
            'days' => $this->count((int) $from->diffInDays($now), 'day'),
            'daysint' => (string) (int) $from->diffInDays($now),
            'datewd' => $from->format('Y-m-d').' ('.$this->weeksAndDays($from, $now).')',
            default => $from->format($this->format),
        };
    }

    private function isKnown(string $format): bool
    {
        return $format === 'datewd' || in_array($format, self::DURATIONS, true);
    }

    /**
     * Custom formats can't contain text, and repeat a character at most 3 times, so they can't be used to spam
     */
    private function sanitize(string $format): string
    {
        $format = preg_replace(['/\\\\./su', '/[^a-z.\-_: ()]+/i'], '', $format) ?? '';

        if (trim($format) === '' || strlen(str_replace(' ', '', $format)) > 15) {
            throw new CommandException('Error: Invalid date format.');
        }

        $used = [];

        return implode('', array_filter(str_split($format), function (string $character) use (&$used) {
            return ($used[$character] = ($used[$character] ?? 0) + 1) <= 3;
        }));
    }

    private function duration(CarbonImmutable $from, CarbonImmutable $now, array $units): string
    {
        $diff = $from->diff($now);
        $amounts = [
            'year' => $diff->y,
            'month' => $diff->m,
            'week' => intdiv($diff->d, 7),
            'day' => $diff->d % 7,
            'hour' => $diff->h,
            'minute' => $diff->i,
            'second' => $diff->s,
        ];

        $parts = [];

        foreach ($units as $unit) {
            if ($amounts[$unit]) {
                $parts[] = $this->count($amounts[$unit], $unit);
            }
        }

        return implode(', ', $parts) ?: 'less than a day';
    }

    private function monthsAndDays(CarbonImmutable $from, CarbonImmutable $now): string
    {
        $diff = $from->diff($now);
        $months = $diff->y * 12 + $diff->m;

        return ($months ? $this->count($months, 'month').', ' : '').$this->count($diff->d, 'day');
    }

    /**
     * Counts the first day as day 1
     */
    private function weeksAndDays(CarbonImmutable $from, CarbonImmutable $now): string
    {
        $days = (int) $from->diffInDays($now) + 1;

        return implode(', ', array_filter([
            $days >= 7 ? $this->count(intdiv($days, 7), 'Week') : null,
            $days % 7 ? $this->count($days % 7, 'Day') : null,
        ]));
    }

    private function count(int $amount, string $unit): string
    {
        return "{$amount} {$unit}".($amount === 1 ? '' : 's');
    }
}
