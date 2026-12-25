<?php

declare(strict_types=1);

namespace App\Infrastructure\MyAnimeList;

use App\Domain\AccountNotReady;
use App\Domain\AnimeId;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;
use App\Domain\Season;
use App\Domain\SeasonAnime;
use App\Domain\SeasonCalendar;
use App\Domain\SeasonName;

/** A season's anime (`/anime/season/<year>/<season>`), all its pages, each anime with its entry on the owner's list. */
final readonly class HttpSeasonCalendar implements SeasonCalendar
{
    private const string FIELDS = 'alternative_titles,media_type,start_date,start_season,num_list_users,my_list_status,'
        . 'num_episodes,mean,source,synopsis,studios,genres';
    /** a season has some 300 */
    private const int PAGES = 5;

    public function __construct(private MyAnimeListApi $api)
    {
    }

    public function in(Season $season): array|AccountNotReady|ListUnavailable
    {
        $path = "/anime/season/$season->year/{$season->name->value}?" . http_build_query([
            'fields' => self::FIELDS,
            'limit' => 500,
        ]);
        $anime = [];
        for ($page = 0; $page < self::PAGES && $path !== null; ++$page) {
            $answer = $this->api->ask('GET', $path);
            if ($answer instanceof NoSuchAnime) {
                return new ListUnavailable('MyAnimeList does not have this season yet');
            }
            if (!is_array($answer)) {
                return $answer;
            }
            if (!is_array($answer['data'] ?? null)) {
                return MyAnimeListApi::notUnderstood();
            }
            foreach ($answer['data'] as $entry) {
                $one = is_array($entry) && is_array($entry['node'] ?? null) ? self::read($entry['node']) : null;
                if ($one !== null) {
                    $anime[] = $one;
                }
            }
            $path = self::nextPage($answer);
        }

        return $anime;
    }

    /** @param array<array-key, mixed> $node */
    private static function read(array $node): ?SeasonAnime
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

    /**
     * Only an address of the API's own is followed: the token goes with it.
     *
     * @param array<array-key, mixed> $answer
     */
    private static function nextPage(array $answer): ?string
    {
        $next = is_array($answer['paging'] ?? null) ? ($answer['paging']['next'] ?? null) : null;

        return is_string($next) && str_starts_with($next, MyAnimeListApi::URL . '/')
            ? substr($next, strlen(MyAnimeListApi::URL))
            : null;
    }
}
