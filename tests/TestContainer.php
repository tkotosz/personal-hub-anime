<?php

declare(strict_types=1);

namespace App\Tests;

use App\Domain\AnimeCatalog;
use App\Domain\AnimeDecks;
use App\Domain\AnimeList;
use App\Domain\PassedAnime;
use App\Domain\SeasonCalendar;
use App\Infrastructure\InMemory\InMemoryAnimeCatalog;
use App\Infrastructure\InMemory\InMemoryAnimeDecks;
use App\Infrastructure\InMemory\InMemoryAnimeList;
use App\Infrastructure\InMemory\InMemoryPassedAnime;
use App\Infrastructure\InMemory\InMemorySeasonCalendar;
use App\Tests\Support\TestClock;
use PDO;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Tkotosz\Container\Container;
use Turnout\Kernel;
use Turnout\Trace\Traces;

/**
 * The application's own container (config/services.php, as the kernel boots it) with a list, seasons and a catalog
 * in memory in place of MyAnimeList, the anime passed on and the decks in memory, a clock the tests set, and an
 * SQLite database in memory for what reads the database directly (health, metrics): what the application tests
 * (Behat calls `create()` for each scenario, behat.php), the port tests and the end-to-end tests run on.
 */
final class TestContainer
{
    private function __construct()
    {
    }

    /** @param array<string, string|object|null> $services more to put in place (a port test's stand-ins) */
    public static function create(array $services = []): Container
    {
        return self::kernel($services)->container();
    }

    /** @param array<string, string|object|null> $services */
    public static function kernel(array $services = []): Kernel
    {
        $list = new InMemoryAnimeList();
        $calendar = new InMemorySeasonCalendar($list);
        $catalog = new InMemoryAnimeCatalog($list);
        $clock = new TestClock();

        return Kernel::boot(dirname(__DIR__), [
            InMemoryAnimeList::class => $list,
            AnimeList::class => $list,
            InMemorySeasonCalendar::class => $calendar,
            SeasonCalendar::class => $calendar,
            InMemoryAnimeCatalog::class => $catalog,
            AnimeCatalog::class => $catalog,
            AnimeDecks::class => new InMemoryAnimeDecks($clock),
            PassedAnime::class => new InMemoryPassedAnime(),
            TestClock::class => $clock,
            ClockInterface::class => $clock,
            PDO::class => self::database(),
            // what the service logs, kept out of the tests' output
            LoggerInterface::class => new NullLogger(),
            // no runs kept: a test's failures are its own output
            Traces::class => null,
            ...$services,
        ]);
    }

    /** SQLite in memory with the table the metrics endpoint reads. */
    private static function database(): PDO
    {
        $pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('CREATE TABLE passed_anime (mal_id INTEGER PRIMARY KEY, passed_at TEXT)');

        return $pdo;
    }
}
