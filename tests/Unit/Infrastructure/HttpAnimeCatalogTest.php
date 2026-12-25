<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure;

use App\Domain\AccountNotReady;
use App\Domain\AnimeId;
use App\Domain\ListUnavailable;
use App\Tests\Support\Made;
use App\Tests\Support\PlayedMyAnimeList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

/** What is asked of MyAnimeList for titles and numbers, and what goes wrong. */
final class HttpAnimeCatalogTest extends TestCase
{
    private const array NOTHING = ['data' => [], 'paging' => []];

    public function testATitleIsAskedForAsTheSearchTakesIt(): void
    {
        $played = new PlayedMyAnimeList();
        $played->answers = [PlayedMyAnimeList::json(self::NOTHING), PlayedMyAnimeList::json(self::NOTHING)];

        // too short for the search: nothing is found, the others are asked
        self::assertSame([[], [], []], $played->catalog()->titled([
            Made::title(str_repeat('é', 70)),
            Made::title('86'),
            Made::title('Mob & Co'),
        ]));

        self::assertCount(2, $played->requests);
        parse_str(explode('?', $played->requests[0][1])[1] ?? '', $asked);
        self::assertSame(str_repeat('é', 64), $asked['q'] ?? null);
        self::assertSame('5', $asked['limit'] ?? null);
        self::assertIsString($asked['fields'] ?? null);
        self::assertStringContainsString('my_list_status', $asked['fields']);
        self::assertStringContainsString('q=Mob+%26+Co', $played->requests[1][1]);
    }

    public function testManyAreAskedInTheirOrder(): void
    {
        $ids = array_map(static fn (int $id): AnimeId => Made::anime((string) $id), range(101, 123));
        $played = new PlayedMyAnimeList(array_fill_keys(range(101, 123), null));

        $anime = $played->catalog()->numbered($ids);

        self::assertIsArray($anime);
        self::assertEquals($ids, array_column($anime, 'id'));
        self::assertCount(23, $played->requests);
        self::assertSame(1, $played->tokensAsked);
    }

    public function testNoneAskedForIsNoRequest(): void
    {
        $played = new PlayedMyAnimeList();

        self::assertSame([], $played->catalog()->numbered([]));
        self::assertSame([], $played->requests);
    }

    public function testARefusedTokenIsAskedForAnewOnce(): void
    {
        $played = new PlayedMyAnimeList([101 => null, 102 => null]);
        $played->answers = [PlayedMyAnimeList::json([], 401), PlayedMyAnimeList::json([], 401)];

        self::assertCount(2, (array) $played->catalog()->numbered([Made::anime('101'), Made::anime('102')]));
        self::assertSame(2, $played->tokensAsked);
        self::assertCount(4, $played->requests);
    }

    /** @return iterable<string, array{MockResponse}> */
    public static function answersNotUsable(): iterable
    {
        yield 'too many requests' => [PlayedMyAnimeList::json([], 403)];
        yield 'no connection' => [new MockResponse('', ['error' => 'refused'])];
        yield 'another anime' => [PlayedMyAnimeList::json(['id' => 7, 'title' => 'Harbor Stars'])];
        yield 'nothing in it' => [PlayedMyAnimeList::json([])];
    }

    #[DataProvider('answersNotUsable')]
    public function testOneWithoutAnAnswerIsNotLeftOut(MockResponse $answer): void
    {
        $played = new PlayedMyAnimeList([101 => null, 102 => null]);
        $played->answers = [clone $answer];
        $numbered = $played->catalog()->numbered([Made::anime('101'), Made::anime('102')]);
        self::assertInstanceOf(ListUnavailable::class, $numbered);

        $played = new PlayedMyAnimeList();
        $played->answers = [clone $answer, PlayedMyAnimeList::json(self::NOTHING)];
        $titled = $played->catalog()->titled([Made::title('Harbor Stars'), Made::title('Crystal Bloom')]);
        self::assertInstanceOf(ListUnavailable::class, $titled);
    }

    public function testWithoutAConnectionNothingIsAsked(): void
    {
        $played = new PlayedMyAnimeList();
        $played->noToken = PlayedMyAnimeList::json(['error' => 'not_granted'], 409);

        self::assertInstanceOf(AccountNotReady::class, $played->catalog()->titled([Made::title('Harbor Stars')]));
        self::assertSame([], $played->requests);
    }
}
