<?php

declare(strict_types=1);

namespace App\Infrastructure\MyAnimeList;

use App\Domain\AccountNotReady;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;
use App\Domain\Season;
use App\Domain\SeasonCalendar;

/** A season's anime (`/anime/season/<year>/<season>`), all its pages, each anime with its entry on the owner's list. */
final readonly class HttpSeasonCalendar implements SeasonCalendar
{
    /** a season has some 300 */
    private const int PAGES = 5;

    public function __construct(private MyAnimeListApi $api)
    {
    }

    public function in(Season $season): array|AccountNotReady|ListUnavailable
    {
        $path = "/anime/season/$season->year/{$season->name->value}?" . http_build_query([
            'fields' => AnimeNode::FIELDS,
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
                $one = is_array($entry) && is_array($entry['node'] ?? null) ? AnimeNode::read($entry['node']) : null;
                if ($one !== null) {
                    $anime[] = $one;
                }
            }
            $path = self::nextPage($answer);
        }

        return $anime;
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
