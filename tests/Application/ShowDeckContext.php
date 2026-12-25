<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ChosenDeck;
use App\Application\ShowDeck\Data\DealtDeck;
use App\Application\ShowDeck\ShowDeck;
use App\Domain\AnimeDeck;
use App\Domain\AnimeDecks;
use App\Tests\Support\Made;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the ShowDeck use case (features/show_deck.feature). */
final class ShowDeckContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly AnimeDecks $decks,
        private readonly LastResult $lastResult,
    ) {
    }

    #[When('the owner opens the deck :name')]
    public function theOwnerOpensTheDeck(string $name): void
    {
        // the first one made, which may have nothing left and be listed no more
        $deck = $this->decks->find('1');
        Assert::isInstanceOf($deck, AnimeDeck::class);
        Assert::same($deck->name, $name);
        $this->show($deck->id);
    }

    #[When('the owner opens a deck that does not exist')]
    public function theOwnerOpensNoDeck(): void
    {
        $this->show('none');
    }

    #[Then('/^the deck\'s anime to decide are "([^"]*)"$/')]
    public function theAnimeToDecideAre(string $titles): void
    {
        Assert::same(Made::titles($this->dealt()->toDecide), $titles);
    }

    #[Then('/^the deck\'s anime passed on are "([^"]*)"$/')]
    public function theAnimePassedOnAre(string $titles): void
    {
        Assert::same(Made::titles($this->dealt()->passed), $titles);
    }

    private function show(string $id): void
    {
        $this->lastResult->value = $this->pipelines->run(ShowDeck::class, new ChosenDeck($id));
    }

    private function dealt(): DealtDeck
    {
        Assert::isInstanceOf($this->lastResult->value, DealtDeck::class);

        return $this->lastResult->value;
    }
}
