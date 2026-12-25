<?php

declare(strict_types=1);

namespace App\Tests;

use App\Domain\AnimeList;
use App\Infrastructure\InMemory\InMemoryAnimeList;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Tkotosz\Container\Container;
use Turnout\Kernel;
use Turnout\Trace\Traces;

/**
 * The application's own container (config/services.php, as the kernel boots it) with a list in memory in place
 * of MyAnimeList: what the application tests (Behat calls `create()` for each scenario, behat.php), the port
 * tests and the end-to-end tests run on.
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

        return Kernel::boot(dirname(__DIR__), [
            InMemoryAnimeList::class => $list,
            AnimeList::class => $list,
            // what the service logs, kept out of the tests' output
            LoggerInterface::class => new NullLogger(),
            // no runs kept: a test's failures are its own output
            Traces::class => null,
            ...$services,
        ]);
    }
}
