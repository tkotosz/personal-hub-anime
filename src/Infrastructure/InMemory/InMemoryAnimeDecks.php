<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\AnimeDeck;
use App\Domain\AnimeDecks;
use App\Domain\AnimeId;
use App\Domain\NewDeck;
use App\Domain\NoSuchDeck;
use Psr\Clock\ClockInterface;

final class InMemoryAnimeDecks implements AnimeDecks
{
    /** @var array<string, AnimeDeck> the newest first */
    private array $decks = [];
    private int $made = 0;

    public function __construct(private readonly ClockInterface $clock)
    {
    }

    public function open(): array
    {
        return array_values(
            array_filter($this->decks, static fn (AnimeDeck $deck): bool => $deck->undecided !== []),
        );
    }

    public function find(string $id): AnimeDeck|NoSuchDeck
    {
        return $this->decks["deck $id"] ?? new NoSuchDeck();
    }

    public function add(NewDeck $deck): AnimeDeck
    {
        $id = (string) ++$this->made;
        $made = new AnimeDeck($id, $deck->name, $deck->source, $this->clock->now(), $deck->anime, $deck->anime);
        $this->decks = ["deck $id" => $made] + $this->decks;

        return $made;
    }

    public function remove(AnimeDeck $deck): void
    {
        unset($this->decks["deck $deck->id"]);
    }

    public function decided(AnimeId $anime): void
    {
        $this->change($anime, false);
    }

    public function undecided(AnimeId $anime): void
    {
        $this->change($anime, true);
    }

    private function change(AnimeId $anime, bool $isOpen): void
    {
        foreach ($this->decks as $key => $deck) {
            $undecided = array_filter($deck->anime, static fn (AnimeId $one): bool => $one->equals($anime)
                ? $isOpen
                : array_filter($deck->undecided, $one->equals(...)) !== []);
            $this->decks[$key] = new AnimeDeck(
                $deck->id,
                $deck->name,
                $deck->source,
                $deck->madeAt,
                $deck->anime,
                array_values($undecided),
            );
        }
    }
}
