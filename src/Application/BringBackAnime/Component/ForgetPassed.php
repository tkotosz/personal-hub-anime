<?php

declare(strict_types=1);

namespace App\Application\BringBackAnime\Component;

use App\Domain\AnimeDecks;
use App\Domain\AnimeId;
use App\Domain\PassedAnime;

final readonly class ForgetPassed
{
    public function __construct(private PassedAnime $passed, private AnimeDecks $decks)
    {
    }

    public function __invoke(AnimeId $anime): AnimeId
    {
        $this->passed->remove($anime);
        $this->decks->undecided($anime);

        return $anime;
    }
}
