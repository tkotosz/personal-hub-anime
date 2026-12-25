<?php

declare(strict_types=1);

namespace App\Domain;

/** Every anime there is, with what the owner's list says of them, asked at MyAnimeList each time. */
interface AnimeCatalog
{
    /**
     * @param list<AnimeTitle> $titles
     * @return list<list<SeasonAnime>>|AccountNotReady|ListUnavailable what may be meant by each title, the likeliest
     *     first, in the order of the titles
     */
    public function titled(array $titles): array|AccountNotReady|ListUnavailable;

    /**
     * @param list<AnimeId> $ids
     * @return list<SeasonAnime>|AccountNotReady|ListUnavailable in the order of the numbers, without those that
     *     don't exist
     */
    public function numbered(array $ids): array|AccountNotReady|ListUnavailable;
}
