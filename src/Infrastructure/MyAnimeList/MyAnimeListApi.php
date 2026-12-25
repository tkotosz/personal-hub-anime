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
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * MyAnimeList's API v2 (https://myanimelist.net/apiconfig/references/api/v2), as the owner: with the access
 * token of the connection `myanimelist-account` granted to anime, kept in memory only. Give it an HTTP
 * client without a logger: the token is in the headers.
 */
final readonly class MyAnimeListApi
{
    public const string URL = 'https://api.myanimelist.net/v2';
    private const string PROVIDER = 'myanimelist-account';
    private const int AT_ONCE = 10;

    public function __construct(private HttpClientInterface $http, private Connections $connections)
    {
    }

    public static function notUnderstood(): ListUnavailable
    {
        return new ListUnavailable('MyAnimeList gave an answer that is not understood');
    }

    /**
     * What MyAnimeList answered.
     *
     * @param array<string, string> $form
     * @return array<array-key, mixed>|NoSuchAnime|AccountNotReady|ListUnavailable
     */
    public function ask(
        string $method,
        string $path,
        array $form = [],
    ): array|NoSuchAnime|AccountNotReady|ListUnavailable {
        $answers = $this->send($method, [$path], $form);

        return is_array($answers) ? $answers[0] ?? self::notUnderstood() : $answers;
    }

    /**
     * What it answered to each of many questions, asked a few at a time. One without a usable answer leaves all
     * without.
     *
     * @param list<string> $paths
     * @return list<array<array-key, mixed>|NoSuchAnime>|AccountNotReady|ListUnavailable
     */
    public function askEach(array $paths): array|AccountNotReady|ListUnavailable
    {
        $answers = [];
        foreach (array_chunk($paths, self::AT_ONCE) as $few) {
            $answered = $this->send('GET', $few);
            if (!is_array($answered)) {
                return $answered;
            }
            $answers = [...$answers, ...$answered];
        }

        return $answers;
    }

    /**
     * A token it refuses is asked for anew once: the owner may have connected again since it was given.
     *
     * @param list<string> $paths asked all at once
     * @param array<string, string> $form
     * @return list<array<array-key, mixed>|NoSuchAnime>|AccountNotReady|ListUnavailable
     */
    private function send(
        string $method,
        array $paths,
        array $form = [],
        bool $again = true,
    ): array|AccountNotReady|ListUnavailable {
        try {
            $credential = $this->connections->credential(self::PROVIDER);
        } catch (NoCredential) {
            return new AccountNotReady();
        } catch (ConnectionsUnavailable) {
            return new ListUnavailable('The access to MyAnimeList could not be renewed');
        }
        $options = [
            'headers' => [...$credential->authorization(), 'Accept' => 'application/json'],
            // the owner is waiting for it
            'timeout' => 10,
            'max_duration' => 20,
        ] + ($form === [] ? [] : ['body' => $form]);
        try {
            $responses = array_map(
                fn (string $path): ResponseInterface => $this->http->request($method, self::URL . $path, $options),
                $paths,
            );
        } catch (ExceptionInterface) {
            return new ListUnavailable('MyAnimeList did not answer');
        }
        // every response is read before any is judged: one left unread throws when it is let go
        $read = array_map(self::read(...), $responses);
        if (in_array(401, array_column($read, 0), true)) {
            $this->connections->forget(self::PROVIDER);

            return $again ? $this->send($method, $paths, $form, false) : new AccountNotReady();
        }
        $answers = [];
        foreach ($read as [$status, $body]) {
            $answer = self::understood($status, $body);
            if ($answer instanceof ListUnavailable) {
                return $answer;
            }
            $answers[] = $answer;
        }

        return $answers;
    }

    /** @return array{int, string} the status and the body; status 0 when nothing came */
    private static function read(ResponseInterface $response): array
    {
        try {
            return [$response->getStatusCode(), $response->getContent(false)];
        } catch (ExceptionInterface) {
            return [0, ''];
        }
    }

    /** @return array<array-key, mixed>|NoSuchAnime|ListUnavailable */
    private static function understood(int $status, string $body): array|NoSuchAnime|ListUnavailable
    {
        if ($status === 404) {
            return new NoSuchAnime();
        }
        if ($status !== 200) {
            return new ListUnavailable($status === 0
                ? 'MyAnimeList did not answer'
                : "MyAnimeList answered with HTTP $status");
        }
        try {
            $answer = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return self::notUnderstood();
        }

        return is_array($answer) ? $answer : self::notUnderstood();
    }
}
