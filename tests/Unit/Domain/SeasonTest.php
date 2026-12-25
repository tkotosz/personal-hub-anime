<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\Season;
use App\Tests\Support\Made;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Safe\DateTimeImmutable;

final class SeasonTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> */
    public static function days(): iterable
    {
        yield 'the first day of the year' => ['2027-01-01', 'winter 2027', 'spring 2027'];
        yield 'the last day of winter' => ['2027-03-31', 'winter 2027', 'spring 2027'];
        yield 'spring' => ['2027-04-01', 'spring 2027', 'summer 2027'];
        yield 'summer' => ['2027-07-01', 'summer 2027', 'fall 2027'];
        yield 'the last day of the year' => ['2026-12-31', 'fall 2026', 'winter 2027'];
    }

    #[DataProvider('days')]
    public function testTheSeasonOfADayAndTheNext(string $day, string $season, string $next): void
    {
        self::assertEquals(Made::season($season), Season::at(new DateTimeImmutable($day)));
        self::assertEquals(Made::season($next), Season::at(new DateTimeImmutable($day))->next());
    }

    public function testASeasonOfAnotherYearIsAnother(): void
    {
        self::assertTrue(Made::season('fall 2026')->equals(Made::season('fall 2026')));
        self::assertFalse(Made::season('fall 2026')->equals(Made::season('fall 2027')));
        self::assertFalse(Made::season('fall 2026')->equals(Made::season('summer 2026')));
    }
}
