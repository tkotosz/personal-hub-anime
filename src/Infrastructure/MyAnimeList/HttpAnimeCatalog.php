<?php

declare(strict_types=1);

namespace App\Infrastructure\MyAnimeList;

use App\Domain\AccountNotReady;
use App\Domain\AnimeCatalog;
use App\Domain\AnimeId;
use App\Domain\AnimeTitle;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;
use App\Domain\SeasonAnime;

/** MyAnimeList's search (`/anime?q=`) and its pages of single anime (`/anime/<id>`). */
final readonly class HttpAnimeCatalog implements AnimeCatalog
{
    /** what the search takes; it refuses anything shorter or longer */
    private const int SHORTEST = 3;
    private const int LONGEST = 64;
    private const int MATCHES = 5;

    public function __construct(private MyAnimeListApi $api)
    {
    }

    public function titled(array $titles): array|AccountNotReady|ListUnavailable
    {
        $paths = [];
        foreach ($titles as $index => $title) {
            // the beginning of a long title finds it as well
            $text = trim(mb_substr($title->asString(), 0, self::LONGEST));
            if (mb_strlen($text) >= self::SHORTEST) {
                $paths[$index] = '/anime?' . http_build_query([
                    'q' => $text,
                    'limit' => self::MATCHES,
                    'fields' => AnimeNode::FIELDS,
                ]);
            }
        }
        $answers = $this->api->askEach(array_values($paths));
        if (!is_array($answers)) {
            return $answers;
        }
        $found = array_fill(0, count($titles), []);
        foreach (array_keys($paths) as $place => $index) {
            $matches = self::matches($answers[$place] ?? []);
            if ($matches === null) {
                return MyAnimeListApi::notUnderstood();
            }
            $found[$index] = $matches;
        }

        return $found;
    }

    public function numbered(array $ids): array|AccountNotReady|ListUnavailable
    {
        $answers = $this->api->askEach(array_map(
            static fn (AnimeId $id): string => "/anime/{$id->asString()}?" . http_build_query([
                'fields' => AnimeNode::FIELDS,
            ]),
            $ids,
        ));
        if (!is_array($answers)) {
            return $answers;
        }
        $anime = [];
        foreach ($answers as $place => $answer) {
            if ($answer instanceof NoSuchAnime) {
                continue;
            }
            $one = AnimeNode::read($answer);
            // an answer about something else must not pass for "not on the list"
            if ($one === null || !isset($ids[$place]) || !$one->id->equals($ids[$place])) {
                return MyAnimeListApi::notUnderstood();
            }
            $anime[] = $one;
        }

        return $anime;
    }

    /**
     * @param array<array-key, mixed>|NoSuchAnime $answer
     * @return list<SeasonAnime>|null null when it is no answer to a search
     */
    private static function matches(array|NoSuchAnime $answer): ?array
    {
        if ($answer instanceof NoSuchAnime || !is_array($answer['data'] ?? null)) {
            return null;
        }
        $matches = [];
        foreach ($answer['data'] as $entry) {
            $one = is_array($entry) && is_array($entry['node'] ?? null) ? AnimeNode::read($entry['node']) : null;
            if ($one !== null) {
                $matches[] = $one;
            }
        }

        return $matches;
    }
}
