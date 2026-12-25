<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\AnimeDeck;
use App\Domain\AnimeDecks;
use App\Domain\AnimeId;
use App\Domain\NewDeck;
use App\Domain\NoSuchDeck;
use App\Infrastructure\InMemory\InMemoryAnimeDecks;
use App\Infrastructure\Postgres\PostgresAnimeDecks;
use App\Tests\Support\Made;
use App\Tests\Support\PostgresSchema;
use App\Tests\Support\TestClock;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The same cases for the decks, in memory and in PostgreSQL. */
final class AnimeDecksTest extends TestCase
{
    private static ?PostgresSchema $schema = null;

    protected function tearDown(): void
    {
        self::$schema?->drop();
        self::$schema = null;
    }

    /** @return iterable<string, array{Closure(TestClock): AnimeDecks}> */
    public static function stores(): iterable
    {
        yield 'in memory' => [static fn (TestClock $clock): AnimeDecks => new InMemoryAnimeDecks($clock)];
        yield 'PostgreSQL' => [static function (TestClock $clock): AnimeDecks {
            self::$schema = PostgresSchema::create();

            return new PostgresAnimeDecks(self::$schema->pdo, $clock);
        }];
    }

    /** @param Closure(TestClock): AnimeDecks $store */
    #[DataProvider('stores')]
    public function testADeckIsKeptAsItWasMade(Closure $store): void
    {
        $clock = new TestClock();
        $decks = $store($clock);
        self::assertSame([], $decks->open());

        $made = $decks->add(self::deck("Mio's top 3", 'https://videos.example/1', '103', '101', '102'));

        self::assertSame("Mio's top 3", $made->name);
        self::assertSame('https://videos.example/1', $made->source);
        self::assertSame($clock->now()->getTimestamp(), $made->madeAt->getTimestamp());
        self::assertSame(['103', '101', '102'], self::numbers($made->anime));
        self::assertSame(['103', '101', '102'], self::numbers($made->undecided));
        self::assertEquals($made, $decks->find($made->id));
        self::assertEquals([$made], $decks->open());
    }

    /** @param Closure(TestClock): AnimeDecks $store */
    #[DataProvider('stores')]
    public function testDecidingReachesEveryDeckAndTheNewestComesFirst(Closure $store): void
    {
        $clock = new TestClock();
        $decks = $store($clock);
        $old = $decks->add(self::deck('Old', null, '101', '102'));
        $clock->pass(1);
        $new = $decks->add(self::deck('New', null, '102'));
        self::assertSame(['New', 'Old'], array_column($decks->open(), 'name'));
        self::assertNull($new->source);

        $decks->decided(Made::anime('102'));
        $decks->decided(Made::anime('999'));
        self::assertSame(['Old'], array_column($decks->open(), 'name'));
        self::assertSame(['101'], self::undecided($decks, $old));
        self::assertSame([], self::undecided($decks, $new));

        $decks->undecided(Made::anime('102'));
        self::assertSame(['101', '102'], self::undecided($decks, $old));
        self::assertSame(['New', 'Old'], array_column($decks->open(), 'name'));
    }

    /** @param Closure(TestClock): AnimeDecks $store */
    #[DataProvider('stores')]
    public function testADeckIsRemoved(Closure $store): void
    {
        $decks = $store(new TestClock());
        $gone = $decks->add(self::deck('Gone', null, '101'));
        $decks->add(self::deck('Stays', null, '101'));

        $decks->remove($gone);

        self::assertSame(['Stays'], array_column($decks->open(), 'name'));
        self::assertInstanceOf(NoSuchDeck::class, $decks->find($gone->id));
        self::assertInstanceOf(NoSuchDeck::class, $decks->find("no 'ID'"));
    }

    private static function deck(string $name, ?string $source, string ...$ids): NewDeck
    {
        $deck = NewDeck::from($name, $source, array_values($ids));
        self::assertInstanceOf(NewDeck::class, $deck);

        return $deck;
    }

    /** @return list<string> */
    private static function undecided(AnimeDecks $decks, AnimeDeck $deck): array
    {
        $found = $decks->find($deck->id);
        self::assertInstanceOf(AnimeDeck::class, $found);

        return self::numbers($found->undecided);
    }

    /**
     * @param list<AnimeId> $anime
     * @return list<string>
     */
    private static function numbers(array $anime): array
    {
        return array_map(static fn (AnimeId $one): string => $one->asString(), $anime);
    }
}
