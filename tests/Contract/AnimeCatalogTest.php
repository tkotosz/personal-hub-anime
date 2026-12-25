<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\AnimeCatalog;
use App\Infrastructure\InMemory\InMemoryAnimeCatalog;
use App\Infrastructure\InMemory\InMemoryAnimeList;
use App\Infrastructure\MyAnimeList\HttpAnimeCatalog;
use App\Tests\Support\Made;
use App\Tests\Support\PlayedMyAnimeList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

/** The same questions to both catalogs. */
final class AnimeCatalogTest extends TestCase
{
    /** @return iterable<string, array{AnimeCatalog}> */
    public static function searched(): iterable
    {
        yield InMemoryAnimeCatalog::class => [self::inMemory()];
        $played = new PlayedMyAnimeList();
        $played->answers = [
            PlayedMyAnimeList::json(['data' => [['node' => self::crystal()]], 'paging' => []]),
            PlayedMyAnimeList::json(['data' => [], 'paging' => []]),
        ];
        yield HttpAnimeCatalog::class => [$played->catalog()];
    }

    #[DataProvider('searched')]
    public function testTitlesAreSearched(AnimeCatalog $catalog): void
    {
        self::assertEquals(
            [[Made::seasonAnime('102', 'Crystal Bloom', isListed: true)], []],
            $catalog->titled([Made::title('crystal'), Made::title('Paper Moon')]),
        );
    }

    /** @return iterable<string, array{AnimeCatalog}> */
    public static function numbered(): iterable
    {
        yield InMemoryAnimeCatalog::class => [self::inMemory()];
        $played = new PlayedMyAnimeList();
        $played->answers = [
            PlayedMyAnimeList::json(self::crystal()),
            new MockResponse('{"error": "not_found"}', ['http_code' => 404]),
            PlayedMyAnimeList::json(['id' => 101, 'title' => 'Harbor Stars', 'media_type' => 'tv']),
        ];
        yield HttpAnimeCatalog::class => [$played->catalog()];
    }

    #[DataProvider('numbered')]
    public function testNumbersAreLookedUp(AnimeCatalog $catalog): void
    {
        self::assertEquals(
            [Made::seasonAnime('102', 'Crystal Bloom', isListed: true), Made::seasonAnime('101', 'Harbor Stars')],
            $catalog->numbered([Made::anime('102'), Made::anime('999'), Made::anime('101')]),
        );
    }

    private static function inMemory(): InMemoryAnimeCatalog
    {
        $catalog = new InMemoryAnimeCatalog(new InMemoryAnimeList());
        $catalog->know(Made::seasonAnime('101', 'Harbor Stars'));
        $catalog->know(Made::seasonAnime('102', 'Crystal Bloom', isListed: true));

        return $catalog;
    }

    /** @return array<string, mixed> */
    private static function crystal(): array
    {
        return ['id' => 102, 'title' => 'Crystal Bloom', 'media_type' => 'tv',
            'my_list_status' => ['status' => 'completed']];
    }
}
