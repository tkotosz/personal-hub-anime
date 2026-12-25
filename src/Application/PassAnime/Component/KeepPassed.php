<?php

declare(strict_types=1);

namespace App\Application\PassAnime\Component;

use App\Domain\AnimeDecks;
use App\Domain\AnimeId;
use App\Domain\PassedAnime;

final readonly class KeepPassed
{
    public function __construct(private PassedAnime $passed, private AnimeDecks $decks)
    {
    }

    public function __invoke(AnimeId $anime): AnimeId
    {
        $this->passed->add($anime);
        $this->decks->decided($anime);

        return $anime;
    }
}
