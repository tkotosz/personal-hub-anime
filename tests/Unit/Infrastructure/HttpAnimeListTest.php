<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure;

use App\Domain\AccountNotReady;
use App\Domain\ListEntry;
use App\Domain\ListUnavailable;
use App\Tests\Support\Made;
use App\Tests\Support\PlayedMyAnimeList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

/** What is sent to MyAnimeList, and what each answer that goes wrong becomes. */
final class HttpAnimeListTest extends TestCase
{
    public function testTheRequests(): void
    {
        $played = new PlayedMyAnimeList([101 => null]);
        $list = $played->list();

        $list->entry(Made::anime('101'));
        $list->plan(Made::anime('101'));

        self::assertSame([
            ['GET', '/anime/101?fields=my_list_status', '', 'Authorization: Bearer token-1'],
            ['PATCH', '/anime/101/my_list_status', 'status=plan_to_watch', 'Authorization: Bearer token-1'],
        ], $played->requests);
    }

    public function testARefusedTokenIsAskedForAnewOnce(): void
    {
        $played = new PlayedMyAnimeList([101 => 'watching']);
        $played->answers = [self::refused()];

        self::assertInstanceOf(ListEntry::class, $played->list()->entry(Made::anime('101')));
        self::assertSame(
            ['Authorization: Bearer token-1', 'Authorization: Bearer token-2'],
            array_column($played->requests, 3),
        );
    }

    public function testATokenRefusedTwiceIsTheOwnersToMend(): void
    {
        $played = new PlayedMyAnimeList([101 => 'watching']);
        $played->answers = [self::refused(), self::refused()];

        self::assertInstanceOf(AccountNotReady::class, $played->list()->entry(Made::anime('101')));
        self::assertCount(2, $played->requests);
    }

    public function testWithoutAConnectionNothingIsSent(): void
    {
        $played = new PlayedMyAnimeList([101 => null]);
        $played->noToken = PlayedMyAnimeList::json(['error' => 'not_granted'], 409);

        self::assertInstanceOf(AccountNotReady::class, $played->list()->plan(Made::anime('101')));
        self::assertSame([], $played->requests);
    }

    public function testConnectionsNotAnsweringPasses(): void
    {
        $played = new PlayedMyAnimeList([101 => null]);
        $played->noToken = PlayedMyAnimeList::json(['error' => 'provider_unavailable'], 503);

        self::assertInstanceOf(ListUnavailable::class, $played->list()->plan(Made::anime('101')));
        self::assertSame([], $played->requests);
    }

    /** @return iterable<string, array{MockResponse}> */
    public static function answersNotUsable(): iterable
    {
        yield 'too many requests' => [PlayedMyAnimeList::json(['error' => 'forbidden'], 403)];
        yield 'down' => [new MockResponse('<html>', ['http_code' => 503])];
        yield 'not JSON' => [new MockResponse('<html>')];
        yield 'not an object' => [new MockResponse('"x"')];
        yield 'no connection' => [new MockResponse('', ['error' => 'refused'])];
        // must never pass for "not on the list": the status would be replaced
        yield 'another anime' => [PlayedMyAnimeList::json(['id' => 102])];
        yield 'nothing in it' => [PlayedMyAnimeList::json([])];
        yield 'a status it did not have before' => [
            PlayedMyAnimeList::json(['id' => 101, 'my_list_status' => ['status' => 'skipped']]),
        ];
    }

    #[DataProvider('answersNotUsable')]
    public function testAnAnswerThatIsNoAnswer(MockResponse $answer): void
    {
        $played = new PlayedMyAnimeList([101 => null]);
        $played->answers = [$answer];

        self::assertInstanceOf(ListUnavailable::class, $played->list()->entry(Made::anime('101')));
    }

    private static function refused(): MockResponse
    {
        return PlayedMyAnimeList::json(['error' => 'invalid_token'], 401);
    }
}
