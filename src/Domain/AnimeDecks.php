<?php

declare(strict_types=1);

namespace App\Domain;

/** The decks made from lists of anime. */
interface AnimeDecks
{
    /** @return list<AnimeDeck> those with something left to decide, the newest first */
    public function open(): array;

    /** One with nothing left to decide is still found. */
    public function find(string $id): AnimeDeck|NoSuchDeck;

    public function add(NewDeck $deck): AnimeDeck;

    public function remove(AnimeDeck $deck): void;

    /** The owner planned the anime or passed on it: no deck asks about it any more. */
    public function decided(AnimeId $anime): void;

    /** The owner wants to decide about the anime again, in every deck that has it. */
    public function undecided(AnimeId $anime): void;
}
