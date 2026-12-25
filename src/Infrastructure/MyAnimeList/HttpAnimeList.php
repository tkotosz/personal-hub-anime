<?php

declare(strict_types=1);

namespace App\Infrastructure\MyAnimeList;

use App\Domain\AccountNotReady;
use App\Domain\AnimeId;
use App\Domain\AnimeList;
use App\Domain\ListEntry;
use App\Domain\ListStatus;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;

/** The owner's list through MyAnimeList's API. */
final readonly class HttpAnimeList implements AnimeList
{
    public function __construct(private MyAnimeListApi $api)
    {
    }

    public function entry(AnimeId $anime): ListEntry|NoSuchAnime|AccountNotReady|ListUnavailable|null
    {
        $answer = $this->api->ask('GET', '/anime/' . $anime->asString() . '?fields=my_list_status');
        if (!is_array($answer)) {
            return $answer;
        }
        // an answer about something else must not pass for "not on the list"
        if (!is_int($answer['id'] ?? null) || (string) $answer['id'] !== $anime->asString()) {
            return MyAnimeListApi::notUnderstood();
        }

        // left out when the anime is not on the list
        return isset($answer['my_list_status']) ? self::read($anime, $answer['my_list_status']) : null;
    }

    public function plan(AnimeId $anime): ListEntry|NoSuchAnime|AccountNotReady|ListUnavailable
    {
        $answer = $this->api->ask(
            'PATCH',
            '/anime/' . $anime->asString() . '/my_list_status',
            ['status' => ListStatus::PlanToWatch->value],
        );

        return is_array($answer) ? self::read($anime, $answer) : $answer;
    }

    private static function read(AnimeId $anime, mixed $listStatus): ListEntry|ListUnavailable
    {
        $status = is_array($listStatus) ? ($listStatus['status'] ?? null) : null;
        $status = is_string($status) ? ListStatus::tryFrom($status) : null;

        return $status === null ? MyAnimeListApi::notUnderstood() : new ListEntry($anime, $status);
    }
}
