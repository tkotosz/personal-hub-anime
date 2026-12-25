<?php

declare(strict_types=1);

namespace App\Infrastructure\MyAnimeList;

use App\Domain\AccountNotReady;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;
use JsonException;
use PersonalHub\Sdk\Connections\Connections;
use PersonalHub\Sdk\Connections\ConnectionsUnavailable;
use PersonalHub\Sdk\Connections\NoCredential;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * MyAnimeList's API v2 (https://myanimelist.net/apiconfig/references/api/v2), as the owner: with the access
 * token of the connection `myanimelist-account` granted to anime, kept in memory only. Give it an HTTP
 * client without a logger: the token is in the headers.
 */
final readonly class MyAnimeListApi
{
    public const string URL = 'https://api.myanimelist.net/v2';
    private const string PROVIDER = 'myanimelist-account';

    public function __construct(private HttpClientInterface $http, private Connections $connections)
    {
    }

    public static function notUnderstood(): ListUnavailable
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
    public function ask(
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
            $response = $this->http->request($method, self::URL . $path, [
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
