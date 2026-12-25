<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\AnimeList;
use App\Domain\ListEntry;
use App\Domain\ListStatus;
use App\Domain\NoSuchAnime;
use App\Infrastructure\InMemory\InMemoryAnimeList;
use App\Infrastructure\MyAnimeList\HttpAnimeList;
use App\Tests\Support\Made;
use App\Tests\Support\PlayedMyAnimeList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Both lists behave the same: the one the application tests run on, and the HTTP one on a played MyAnimeList.
 * Each knows the anime 101 (not on the list) and 102 (completed).
 */
final class AnimeListTest extends TestCase
{
    /** @return iterable<class-string<AnimeList>, array{AnimeList}> */
    public static function lists(): iterable
    {
        $inMemory = new InMemoryAnimeList();
        $inMemory->know(Made::anime('101'));
        $inMemory->know(Made::anime('102'), ListStatus::Completed);
        yield InMemoryAnimeList::class => [$inMemory];
        yield HttpAnimeList::class => [new PlayedMyAnimeList([101 => null, 102 => 'completed'])->list()];
    }

    #[DataProvider('lists')]
    public function testAnEntryIsWhatTheListSays(AnimeList $list): void
    {
        self::assertNull($list->entry(Made::anime('101')));
        self::assertEquals(new ListEntry(Made::anime('102'), ListStatus::Completed), $list->entry(Made::anime('102')));
        self::assertInstanceOf(NoSuchAnime::class, $list->entry(Made::anime('103')));
    }

    #[DataProvider('lists')]
    public function testAPlannedAnimeIsOnTheList(AnimeList $list): void
    {
        $planned = new ListEntry(Made::anime('101'), ListStatus::PlanToWatch);

        self::assertEquals($planned, $list->plan(Made::anime('101')));
        self::assertEquals($planned, $list->entry(Made::anime('101')));
        self::assertInstanceOf(NoSuchAnime::class, $list->plan(Made::anime('103')));
    }

    #[DataProvider('lists')]
    public function testPlanningReplacesAStatus(AnimeList $list): void
    {
        $list->plan(Made::anime('102'));

        self::assertEquals(
            new ListEntry(Made::anime('102'), ListStatus::PlanToWatch),
            $list->entry(Made::anime('102')),
        );
    }
}
