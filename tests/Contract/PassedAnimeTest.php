<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\PassedAnime;
use App\Infrastructure\InMemory\InMemoryPassedAnime;
use App\Infrastructure\Postgres\PostgresPassedAnime;
use App\Tests\Support\Made;
use App\Tests\Support\PostgresSchema;
use App\Tests\Support\TestClock;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The same cases for the anime passed on, in memory and in PostgreSQL. */
final class PassedAnimeTest extends TestCase
{
    private static ?PostgresSchema $schema = null;

    protected function tearDown(): void
    {
        self::$schema?->drop();
        self::$schema = null;
    }

    /** @return iterable<string, array{Closure(TestClock): PassedAnime}> */
    public static function stores(): iterable
    {
        yield 'in memory' => [static fn (TestClock $clock): PassedAnime => new InMemoryPassedAnime()];
        yield 'PostgreSQL' => [static function (TestClock $clock): PassedAnime {
            self::$schema = PostgresSchema::create();

            return new PostgresPassedAnime(self::$schema->pdo, $clock);
        }];
    }

    /** @param Closure(TestClock): PassedAnime $store */
    #[DataProvider('stores')]
    public function testTheLastOnePassedOnComesFirst(Closure $store): void
    {
        $clock = new TestClock();
        $passed = $store($clock);
        self::assertSame([], $passed->all());

        foreach (['103', '101', '102', '103'] as $id) {
            $passed->add(Made::anime($id));
            $clock->pass(1);
        }
        self::assertEquals([Made::anime('102'), Made::anime('101'), Made::anime('103')], $passed->all());

        $passed->remove(Made::anime('101'));
        $passed->remove(Made::anime('999'));
        self::assertEquals([Made::anime('102'), Made::anime('103')], $passed->all());
    }
}
