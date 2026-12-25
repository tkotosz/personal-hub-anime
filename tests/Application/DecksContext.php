<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ShowDecks\Data\DeckList;
use App\Application\ShowDecks\Data\OpenDecks;
use App\Application\ShowDecks\ShowDecks;
use App\Domain\AnimeDeck;
use App\Domain\AnimeDecks;
use App\Domain\NewDeck;
use App\Domain\NoSuchDeck;
use App\Infrastructure\InMemory\InMemoryAnimeCatalog;
use App\Tests\Support\Made;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The anime there are and the decks, before a use case and after it; the open decks are what ShowDecks gives. */
final class DecksContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryAnimeCatalog $catalog,
        private readonly AnimeDecks $decks,
        private readonly LastResult $lastResult,
    ) {
    }

    #[Given('there are these anime')]
    public function thereAreTheseAnime(TableNode $anime): void
    {
        foreach ($anime->getHash() as $row) {
            $this->catalog->know(Made::seasonAnime($row['id'], $row['title'], isListed: $row['list'] !== ''));
        }
    }

    #[Given('the deck :name of the anime :ids')]
    public function theDeckOf(string $name, string $ids): void
    {
        $deck = NewDeck::from($name, null, explode(', ', $ids));
        Assert::isInstanceOf($deck, NewDeck::class);
        $this->decks->add($deck);
    }

    #[Then('the open decks are :names')]
    public function theOpenDecksAre(string $names): void
    {
        Assert::same(implode(', ', array_column($this->open(), 'name')), $names);
    }

    #[Then('there are no open decks')]
    public function thereAreNoOpenDecks(): void
    {
        Assert::same($this->open(), []);
    }

    #[Then('the deck :name has :count left')]
    public function theDeckHasLeft(string $name, int $count): void
    {
        $left = [];
        foreach ($this->open() as $deck) {
            $left[$deck->name] = count($deck->undecided);
        }
        Assert::same($left[$name] ?? null, $count);
    }

    #[Then('there is no such deck')]
    public function thereIsNoSuchDeck(): void
    {
        Assert::isInstanceOf($this->lastResult->value, NoSuchDeck::class);
    }

    /** @return list<AnimeDeck> */
    private function open(): array
    {
        $list = $this->pipelines->run(ShowDecks::class, OpenDecks::All);
        Assert::isInstanceOf($list, DeckList::class);

        return $list->decks;
    }
}
