<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\MakeDeck\Data\DeckMade;
use App\Application\MakeDeck\Data\DeckToMake;
use App\Application\MakeDeck\MakeDeck;
use App\Domain\AnimeId;
use App\Domain\InvalidDeck;
use App\Tests\Support\Made;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the MakeDeck use case (features/make_deck.feature). */
final class MakeDeckContext implements Context
{
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('/^a deck "([^"]*)" is made from "([^"]*)" with the anime "([^"]*)"$/')]
    public function aDeckIsMadeFrom(string $name, string $source, string $ids): void
    {
        $this->make($name, $source, $ids === '' ? [] : explode(', ', $ids));
    }

    #[When('/^a deck "([^"]*)" is made with the anime "([^"]*)"$/')]
    public function aDeckIsMade(string $name, string $ids): void
    {
        $this->make($name, null, explode(', ', $ids));
    }

    #[When('a deck of :count anime is made')]
    public function aDeckOfManyIsMade(int $count): void
    {
        $this->make('Many', null, array_map(strval(...), range(1, $count)));
    }

    #[Then('the deck asks about :titles')]
    public function theDeckAsksAbout(string $titles): void
    {
        $made = $this->made();
        Assert::same(Made::titles($made->list->toDecide), $titles);
        Assert::eq($made->deck?->undecided, array_column($made->list->toDecide, 'id'));
    }

    #[Then('no deck was made')]
    public function noDeckWasMade(): void
    {
        Assert::null($this->made()->deck);
    }

    #[Then('/^"([^"]+)" was left out as on the list$/')]
    public function wasOnTheList(string $titles): void
    {
        Assert::same(Made::titles($this->made()->list->listed), $titles);
    }

    #[Then('/^"([^"]+)" was left out as passed on$/')]
    public function wasPassedOn(string $titles): void
    {
        Assert::same(Made::titles($this->made()->list->passed), $titles);
    }

    #[Then('the number :id was not found')]
    public function wasNotFound(string $id): void
    {
        $unknown = array_map(static fn (AnimeId $one): string => $one->asString(), $this->made()->list->unknown);
        Assert::same($unknown, [$id]);
    }

    #[Then('the deck is refused for its :field')]
    public function theDeckIsRefused(string $field): void
    {
        Assert::isInstanceOf($this->lastResult->value, InvalidDeck::class);
        Assert::same($this->lastResult->value->field, $field);
    }

    /** @param list<string> $ids */
    private function make(string $name, ?string $source, array $ids): void
    {
        $this->lastResult->value = $this->pipelines->run(MakeDeck::class, new DeckToMake($name, $source, $ids));
    }

    private function made(): DeckMade
    {
        Assert::isInstanceOf($this->lastResult->value, DeckMade::class);

        return $this->lastResult->value;
    }
}
