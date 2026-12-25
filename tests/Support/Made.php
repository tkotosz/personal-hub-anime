<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\AnimeId;
use App\Domain\InvalidAnimeId;
use LogicException;

/** Valid values for the tests; a mistake in a test throws. */
final class Made
{
    public static function anime(string $id): AnimeId
    {
        $anime = AnimeId::from($id);
        if ($anime instanceof InvalidAnimeId) {
            throw new LogicException("$id is no number of an anime");
        }

        return $anime;
    }
}
