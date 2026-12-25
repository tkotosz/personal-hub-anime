<?php

declare(strict_types=1);

namespace App\Application\FindAnime\Component;

use App\Application\FindAnime\Data\CheckedTitles;
use App\Application\FindAnime\Data\WantedTitles;
use App\Domain\AnimeTitle;
use App\Domain\InvalidTitles;

final readonly class CheckTitles
{
    /** a question at MyAnimeList each */
    public const int MOST = 25;

    public function __invoke(WantedTitles $command): CheckedTitles|InvalidTitles
    {
        if ($command->titles === [] || count($command->titles) > self::MOST) {
            return new InvalidTitles('Give 1 to ' . self::MOST . ' titles at once.');
        }
        $titles = [];
        foreach ($command->titles as $text) {
            $title = AnimeTitle::from($text);
            if ($title instanceof InvalidTitles) {
                return $title;
            }
            $titles[] = $title;
        }

        return new CheckedTitles($titles);
    }
}
