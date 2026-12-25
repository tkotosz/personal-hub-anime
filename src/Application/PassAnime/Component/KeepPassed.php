<?php

declare(strict_types=1);

namespace App\Application\PassAnime\Component;

use App\Domain\AnimeId;
use App\Domain\PassedAnime;

final readonly class KeepPassed
{
    public function __construct(private PassedAnime $passed)
    {
    }

    public function __invoke(AnimeId $anime): AnimeId
    {
        $this->passed->add($anime);

        return $anime;
    }
}
