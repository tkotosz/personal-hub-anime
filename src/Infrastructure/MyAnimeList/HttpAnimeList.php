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
use JsonException;
use PersonalHub\Sdk\Connections\Connections;
use PersonalHub\Sdk\Connections\ConnectionsUnavailable;
use PersonalHub\Sdk\Connections\NoCredential;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * The owner's list through MyAnimeList's API v2 (https://myanimelist.net/apiconfig/references/api/v2), as
 * the owner: with the access token of the connection `myanimelist-account` granted to anime, kept in
 * memory only. Give it an HTTP client without a logger: the token is in the headers.
 */
final readonly class HttpAnimeList implements AnimeList
{
    private const string API = 'https://api.myanimelist.net/v2/anime/';
    private const string PROVIDER = 'myanimelist-account';

    public function __construct(private HttpClientInterface $http, private Connections $connections)
    {
    }

    public function entry(AnimeId $anime): ListEntry|NoSuchAnime|AccountNotReady|ListUnavailable|null
    {
        $answer = $this->ask('GET', $anime->asString() . '?fields=my_list_status');
        if (!is_array($answer)) {
            return $answer;
        }
        // an answer about something else must not pass for "not on the list"
        if (!is_int($answer['id'] ?? null) || (string) $answer['id'] !== $anime->asString()) {
            return self::notUnderstood();
        }

        // left out when the anime is not on the list
        return isset($answer['my_list_status']) ? self::read($anime, $answer['my_list_status']) : null;
    }

    public function plan(AnimeId $anime): ListEntry|NoSuchAnime|AccountNotReady|ListUnavailable
    {
        $answer = $this->ask(
            'PATCH',
            $anime->asString() . '/my_list_status',
            ['status' => ListStatus::PlanToWatch->value],
        );

        return is_array($answer) ? self::read($anime, $answer) : $answer;
    }

    private static function read(AnimeId $anime, mixed $listStatus): ListEntry|ListUnavailable
    {
        $status = is_array($listStatus) ? ($listStatus['status'] ?? null) : null;
        $status = is_string($status) ? ListStatus::tryFrom($status) : null;

        return $status === null ? self::notUnderstood() : new ListEntry($anime, $status);
    }

    private static function notUnderstood(): ListUnavailable
    {
        return new ListUnavailable('MyAnimeList gave an answer that is not understood');
    }

    /**
     * What MyAnimeList answered. A token it refuses is asked for anew once: the owner may have connected
     * again since it was given.
     *
     * @param array<string, string> $form
     * @return array<array-key, mixed>|NoSuchAnime|AccountNotReady|ListUnavailable
     */
    private function ask(
        string $method,
        string $path,
        array $form = [],
        bool $again = true,
    ): array|NoSuchAnime|AccountNotReady|ListUnavailable {
        try {
            $credential = $this->connections->credential(self::PROVIDER);
        } catch (NoCredential) {
            return new AccountNotReady();
        } catch (ConnectionsUnavailable) {
            return new ListUnavailable('The access to MyAnimeList could not be renewed');
        }
        try {
            $response = $this->http->request($method, self::API . $path, [
                'headers' => [...$credential->authorization(), 'Accept' => 'application/json'],
                // the owner is waiting for it
                'timeout' => 10,
                'max_duration' => 20,
            ] + ($form === [] ? [] : ['body' => $form]));
            $status = $response->getStatusCode();
            $body = $response->getContent(false);
        } catch (ExceptionInterface) {
            return new ListUnavailable('MyAnimeList did not answer');
        }
        if ($status === 401) {
            $this->connections->forget(self::PROVIDER);

            return $again ? $this->ask($method, $path, $form, false) : new AccountNotReady();
        }
        if ($status === 404) {
            return new NoSuchAnime();
        }
        if ($status !== 200) {
            return new ListUnavailable("MyAnimeList answered with HTTP $status");
        }
        try {
            $answer = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return self::notUnderstood();
        }

        return is_array($answer) ? $answer : self::notUnderstood();
    }
}
