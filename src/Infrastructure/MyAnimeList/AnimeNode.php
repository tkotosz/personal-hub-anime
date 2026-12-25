<?php

declare(strict_types=1);

namespace App\Infrastructure\MyAnimeList;

use App\Domain\AnimeId;
use App\Domain\Season;
use App\Domain\SeasonAnime;
use App\Domain\SeasonName;

/** An anime as every list and page of MyAnimeList's API describes it: the fields to ask for, and how they are read. */
final readonly class AnimeNode
{
    public const string FIELDS = 'alternative_titles,media_type,start_date,start_season,num_list_users,my_list_status,'
        . 'num_episodes,mean,source,synopsis,studios,genres';

    /**
     * Null for what is no anime.
     *
     * @param array<array-key, mixed> $node
     */
    public static function read(array $node): ?SeasonAnime
    {
        $id = is_int($node['id'] ?? null) ? AnimeId::from((string) $node['id']) : null;
        $original = self::text($node, 'title');
        if (!$id instanceof AnimeId || $original === null) {
            return null;
        }
        $titles = is_array($node['alternative_titles'] ?? null) ? $node['alternative_titles'] : [];
        $picture = is_array($node['main_picture'] ?? null) ? $node['main_picture'] : [];
        $episodes = $node['num_episodes'] ?? null;
        $score = $node['mean'] ?? null;
        $members = $node['num_list_users'] ?? null;

        return new SeasonAnime(
            $id,
            self::text($titles, 'en') ?? $original,
            $original,
            self::text($node, 'media_type') ?? 'unknown',
            self::text($node, 'start_date'),
            self::season($node['start_season'] ?? null),
            is_int($members) ? $members : 0,
            // left out when it is not on the list; whatever else it says, it is on it
            isset($node['my_list_status']),
            // 0: not known yet
            is_int($episodes) && $episodes > 0 ? $episodes : null,
            is_int($score) || is_float($score) ? (float) $score : null,
            self::text($node, 'source'),
            self::text($node, 'synopsis'),
            self::text($picture, 'large') ?? self::text($picture, 'medium'),
            self::names($node['studios'] ?? null),
            self::names($node['genres'] ?? null),
        );
    }

    private static function season(mixed $season): ?Season
    {
        $year = is_array($season) ? ($season['year'] ?? null) : null;
        $name = is_array($season) ? self::text($season, 'season') : null;
        $name = $name === null ? null : SeasonName::tryFrom($name);

        return is_int($year) && $name !== null ? new Season($year, $name) : null;
    }

    /** @return list<string> */
    private static function names(mixed $named): array
    {
        return array_values(array_filter(array_map(
            static fn (mixed $one): ?string => is_array($one) ? self::text($one, 'name') : null,
            is_array($named) ? $named : [],
        ), is_string(...)));
    }

    /** @param array<array-key, mixed> $values */
    private static function text(array $values, string $name): ?string
    {
        $text = is_string($values[$name] ?? null) ? trim($values[$name]) : '';

        return $text === '' ? null : $text;
    }
}
