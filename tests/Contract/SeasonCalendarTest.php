<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\SeasonAnime;
use App\Domain\SeasonCalendar;
use App\Infrastructure\InMemory\InMemoryAnimeList;
use App\Infrastructure\InMemory\InMemorySeasonCalendar;
use App\Infrastructure\MyAnimeList\HttpSeasonCalendar;
use App\Tests\Support\Made;
use App\Tests\Support\PlayedMyAnimeList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Both calendars give a season's anime as they are: what the owner sees of them is not theirs to say. */
final class SeasonCalendarTest extends TestCase
{
    /** @return iterable<class-string<SeasonCalendar>, array{SeasonCalendar}> */
    public static function calendars(): iterable
    {
        $inMemory = new InMemorySeasonCalendar(new InMemoryAnimeList());
        foreach (self::winter() as $anime) {
            $inMemory->know(Made::season('winter 2027'), $anime);
        }
        yield InMemorySeasonCalendar::class => [$inMemory];

        $played = new PlayedMyAnimeList();
        $winter = ['year' => 2027, 'season' => 'winter'];
        $played->answers = [PlayedMyAnimeList::json(['data' => [
            ['node' => ['id' => 101, 'title' => 'Harbor Stars', 'media_type' => 'tv', 'num_list_users' => 5,
                'start_season' => $winter]],
            ['node' => ['id' => 102, 'title' => 'Sea Song', 'media_type' => 'music',
                'my_list_status' => ['status' => 'completed']]],
        ], 'paging' => []])];
        yield HttpSeasonCalendar::class => [$played->calendar()];
    }

    #[DataProvider('calendars')]
    public function testASeasonsAnime(SeasonCalendar $calendar): void
    {
        self::assertEquals(self::winter(), $calendar->in(Made::season('winter 2027')));
    }

    /** @return list<SeasonAnime> */
    private static function winter(): array
    {
        return [
            Made::seasonAnime('101', 'Harbor Stars', 'tv', Made::season('winter 2027'), 5),
            Made::seasonAnime('102', 'Sea Song', 'music', null, 0, true),
        ];
    }
}
