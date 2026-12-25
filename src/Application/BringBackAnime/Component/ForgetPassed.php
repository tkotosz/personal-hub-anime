<?php

declare(strict_types=1);

namespace App\Application\BringBackAnime\Component;

use App\Domain\AnimeId;
use App\Domain\PassedAnime;

final readonly class ForgetPassed
{
    public function __construct(private PassedAnime $passed)
    {
    }

    public function __invoke(AnimeId $anime): AnimeId
    {
        $this->passed->remove($anime);

        return $anime;
    }
}
