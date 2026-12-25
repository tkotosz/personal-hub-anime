<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure;

use App\Domain\AccountNotReady;
use App\Domain\ListUnavailable;
use App\Domain\SeasonAnime;
use App\Tests\Support\Made;
use App\Tests\Support\PlayedMyAnimeList;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

/** What is asked of MyAnimeList for a season, and how its answers are read. */
final class HttpSeasonCalendarTest extends TestCase
{
    private const string NEXT = 'https://api.myanimelist.net/v2/anime/season/2027/winter?offset=500';

    public function testEverythingAnAnimeSays(): void
    {
        $played = new PlayedMyAnimeList();
        $played->answers = [PlayedMyAnimeList::json(['data' => [['node' => [
            'id' => 101,
            'title' => 'Hoshi no Minato',
            'main_picture' => ['medium' => 'https://example.org/m.jpg', 'large' => 'https://pictures.example/l.jpg'],
            'alternative_titles' => ['synonyms' => [], 'en' => 'Harbor Stars', 'ja' => ''],
            'media_type' => 'tv',
            'start_date' => '2027-01-08',
            'start_season' => ['year' => 2027, 'season' => 'winter'],
            'num_list_users' => 1234,
            'num_episodes' => 12,
            'mean' => 7.5,
            'source' => 'manga',
            'synopsis' => 'A harbor.',
            'studios' => [['id' => 1, 'name' => 'Studio Pier']],
            'genres' => [['id' => 2, 'name' => 'Drama'], ['id' => 3, 'name' => 'Mystery']],
        ]]], 'paging' => []])];

        self::assertEquals([new SeasonAnime(
            Made::anime('101'),
            'Harbor Stars',
            'Hoshi no Minato',
            'tv',
            '2027-01-08',
            Made::season('winter 2027'),
            1234,
            false,
            12,
            7.5,
            'manga',
            'A harbor.',
            'https://pictures.example/l.jpg',
            ['Studio Pier'],
            ['Drama', 'Mystery'],
        )], $played->calendar()->in(Made::season('winter 2027')));

        [$method, $path] = $played->requests[0];
        self::assertSame('GET', $method);
        self::assertStringStartsWith('/anime/season/2027/winter?', $path);
        self::assertStringContainsString('my_list_status', $path);
        self::assertStringContainsString('limit=500', $path);
    }

    public function testWhatIsNotKnownYet(): void
    {
        $played = new PlayedMyAnimeList();
        $played->answers = [PlayedMyAnimeList::json(['data' => [
            ['node' => ['id' => 101, 'title' => 'Harbor Stars', 'media_type' => 'tv', 'num_episodes' => 0,
                'synopsis' => '', 'alternative_titles' => ['en' => ''], 'my_list_status' => ['status' => 'skipped']]],
            ['node' => ['id' => 0, 'title' => 'No number']],
            ['node' => ['id' => 102]],
            'nothing',
        ]])];

        self::assertEquals(
            [Made::seasonAnime('101', 'Harbor Stars', isListed: true)],
            $played->calendar()->in(Made::season('winter 2027')),
        );
    }

    public function testEveryPageIsRead(): void
    {
        $played = new PlayedMyAnimeList();
        $played->answers = [
            self::page(101, self::NEXT),
            // an address elsewhere is not followed: the token would go with it
            self::page(102, 'https://elsewhere.example/v2/anime'),
        ];

        self::assertEquals(
            [Made::seasonAnime('101', 'Harbor Stars'), Made::seasonAnime('102', 'Harbor Stars')],
            $played->calendar()->in(Made::season('winter 2027')),
        );
        self::assertSame('/anime/season/2027/winter?offset=500', $played->requests[1][1]);
        self::assertCount(2, $played->requests);
    }

    public function testAPageThatDoesNotComeIsNotASmallerSeason(): void
    {
        $played = new PlayedMyAnimeList();
        $played->answers = [self::page(101, self::NEXT), PlayedMyAnimeList::json([], 503)];

        self::assertInstanceOf(ListUnavailable::class, $played->calendar()->in(Made::season('winter 2027')));
    }

    public function testWhatGoesWrong(): void
    {
        foreach ([PlayedMyAnimeList::json([], 404), PlayedMyAnimeList::json(['error' => 'x'])] as $answer) {
            $played = new PlayedMyAnimeList();
            $played->answers = [$answer];
            self::assertInstanceOf(ListUnavailable::class, $played->calendar()->in(Made::season('winter 2027')));
        }

        $played = new PlayedMyAnimeList();
        $played->noToken = PlayedMyAnimeList::json(['error' => 'not_granted'], 409);
        self::assertInstanceOf(AccountNotReady::class, $played->calendar()->in(Made::season('winter 2027')));
    }

    private static function page(int $id, string $next): MockResponse
    {
        return PlayedMyAnimeList::json([
            'data' => [['node' => ['id' => $id, 'title' => 'Harbor Stars', 'media_type' => 'tv']]],
            'paging' => ['next' => $next],
        ]);
    }
}
