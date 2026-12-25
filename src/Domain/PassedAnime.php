<?php

declare(strict_types=1);

namespace App\Domain;

/** The anime the owner passed on: not interested. Kept by the hub only; MyAnimeList knows nothing of them. */
interface PassedAnime
{
    /** @return list<AnimeId> the last one passed on first */
    public function all(): array;

    /** One that was passed on before stays so. */
    public function add(AnimeId $anime): void;

    /** One that was not passed on is no matter. */
    public function remove(AnimeId $anime): void;
}
