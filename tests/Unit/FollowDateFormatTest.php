<?php

namespace Tests\Unit;

use App\Commands\FollowDateFormat;
use App\Exceptions\CommandException;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FollowDateFormatTest extends TestCase
{
    #[DataProvider('formats')]
    public function test_formats(string $format, string $expected, string $from = '2024-10-15 10:30:05'): void
    {
        $this->assertSame($expected, new FollowDateFormat($format)->apply(new CarbonImmutable($from), new CarbonImmutable('2026-12-29 12:00:00')));
    }

    public static function formats(): array
    {
        return [
            ['datewd', '2024-10-15 (115 Weeks, 1 Day)'],
            ['mwdhms', '2 years, 2 months, 2 weeks, 1 hour, 29 minutes, 55 seconds'],
            ['ymwdhis', '2 years, 2 months, 2 weeks, 1 hour, 29 minutes, 55 seconds'],
            ['ymwd', '2 years, 2 months, 2 weeks'],
            ['ymwd', 'less than a day', '2026-12-29 09:00:00'],
            ['monthday', '26 months, 14 days'],
            ['monthday', '1 day', '2026-12-28 09:00:00'],
            ['months', '26 months'],
            ['monthsint', '26'],
            ['days', '805 days'],
            ['days', '1 day', '2026-12-28 09:00:00'],
            ['daysint', '805'],
            ['datewd', '2026-12-20 (1 Week, 3 Days)', '2026-12-20 09:00:00'],
            ['dmy', '15-10-2024'],
            ['mdy', '10-15-2024'],
            ['dfy', 'October 15, 2024'],
            ['ljsfy', 'Tuesday 15th of October 2024'],
            ['mdygia', '10-15-2024, 10:30 AM'],
            ['d-m-Y H:i:s', '15-10-2024 10:30:05'],
            ['Y', '2024'],
            ['\H\e\y Y', ' 2024'],
            ['YYYYYY', '202420242024'],
        ];
    }

    #[DataProvider('invalid')]
    public function test_invalid_formats(mixed $format): void
    {
        $this->expectException(CommandException::class);
        new FollowDateFormat($format);
    }

    public static function invalid(): array
    {
        return [[null], [''], ['123'], [['d']], ['\H\i'], ['llllllllllllllll'], ["\xff"]];
    }
}
