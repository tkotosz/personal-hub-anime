<?php

declare(strict_types=1);

namespace App\Application\PlanAnime\Component;

use App\Application\PlanAnime\Data\Planned;
use App\Domain\AnimeDecks;

/** An anime on the list, since now or before, is decided about. */
final readonly class TellDecks
{
    public function __construct(private AnimeDecks $decks)
    {
    }

    public function __invoke(Planned $planned): Planned
    {
        $this->decks->decided($planned->entry->anime);

        return $planned;
    }
}
