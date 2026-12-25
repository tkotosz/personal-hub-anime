<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\AnimeId;
use App\Domain\InvalidAnimeId;
use App\Domain\Season;
use App\Domain\SeasonAnime;
use App\Domain\SeasonName;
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

    /** @param string $text as in "winter 2027" */
    public static function season(string $text): Season
    {
        [$name, $year] = [...explode(' ', $text), ''];

        return new Season((int) $year, SeasonName::from($name));
    }

    public static function seasonAnime(
        string $id,
        string $title,
        string $format = 'tv',
        ?Season $startsIn = null,
        int $members = 0,
        bool $isListed = false,
    ): SeasonAnime {
        return new SeasonAnime(self::anime($id), $title, $title, $format, null, $startsIn, $members, $isListed);
    }
}
