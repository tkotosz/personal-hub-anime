<?php

declare(strict_types=1);

namespace App\Tests\EndToEnd;

use App\Domain\AnimeList;
use App\Infrastructure\InMemory\InMemoryAnimeList;
use App\Infrastructure\MyAnimeList\HttpAnimeList;
use App\Tests\Support\Made;
use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Turnout\Kernel;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

/**
 * End to end, a few on purpose: the service booted as `public/index.php` boots it, its middleware
 * included, on the test container's list.
 */
final class ApplicationTest extends TestCase
{
    public function testTheContractsEndpointsAnswer(): void
    {
        $kernel = TestContainer::kernel();

        $health = $kernel->handle(Requests::get('/health'));
        $metrics = (string) $kernel->handle(Requests::get('/metrics'))->getBody();

        self::assertSame(['status' => 'ok', 'checks' => ['database' => 'ok']], Responses::json($health));
        self::assertStringContainsString("anime_passed 0\n", $metrics);
        self::assertNotSame('', $health->getHeaderLine('x-correlation-id'), 'the middleware ran');
        self::assertSame(404, $kernel->handle(Requests::get('/elsewhere'))->getStatusCode());
    }

    public function testAnAnimeIsPlannedThroughTheApi(): void
    {
        $kernel = TestContainer::kernel();
        $kernel->container()->get(InMemoryAnimeList::class)->know(Made::anime('101'));

        $answer = $kernel->handle(Requests::json('/graphql/admin', [
            'query' => 'mutation { planAnime(malId: "101") { entry { status } added } }',
        ]));

        self::assertSame(
            ['data' => ['planAnime' => ['entry' => ['status' => 'PLAN_TO_WATCH'], 'added' => true]]],
            Responses::json($answer),
        );
    }

    public function testTheRealConfigurationMakesTheHttpList(): void
    {
        $container = Kernel::boot(dirname(__DIR__, 2))->container();

        self::assertInstanceOf(HttpAnimeList::class, $container->get(AnimeList::class));
    }
}
