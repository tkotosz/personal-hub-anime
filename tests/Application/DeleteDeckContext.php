<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ChosenDeck;
use App\Application\DeleteDeck\DeleteDeck;
use App\Domain\AnimeDecks;
use Behat\Behat\Context\Context;
use Behat\Step\When;
use Turnout\Pipelines;

/** The steps of the DeleteDeck use case (features/delete_deck.feature). */
final class DeleteDeckContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly AnimeDecks $decks,
        private readonly LastResult $lastResult,
    ) {
    }

    #[When('the owner deletes the deck :name')]
    public function theOwnerDeletesTheDeck(string $name): void
    {
        foreach ($this->decks->open() as $deck) {
            if ($deck->name === $name) {
                $this->delete($deck->id);
            }
        }
    }

    #[When('the owner deletes a deck that does not exist')]
    public function theOwnerDeletesNoDeck(): void
    {
        $this->delete('none');
    }

    private function delete(string $id): void
    {
        $this->lastResult->value = $this->pipelines->run(DeleteDeck::class, new ChosenDeck($id));
    }
}
