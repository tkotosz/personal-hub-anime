<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Infrastructure\MyAnimeList\HttpAnimeCatalog;
use App\Infrastructure\MyAnimeList\HttpAnimeList;
use App\Infrastructure\MyAnimeList\HttpSeasonCalendar;
use App\Infrastructure\MyAnimeList\MyAnimeListApi;
use PersonalHub\Sdk\Connections\Connections;
use Psr\Clock\ClockInterface;
use Safe\DateTimeImmutable;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use function Safe\json_encode;

/**
 * The connections service and MyAnimeList's API v2 played for the HTTP adapter, in the shape of its
 * documentation: the anime it knows, with the status each has on the list. `$answers` come first, in place
 * of what the API would say.
 */
final class PlayedMyAnimeList
{
    /** @var list<array{string, string, string, string}> method, path, body, authorization */
    public array $requests = [];
    public int $tokensAsked = 0;
    /** @var list<MockResponse> */
    public array $answers = [];
    /** what connections says in place of a token: status and error */
    public ?MockResponse $noToken = null;

    /** @param array<int, string|null> $known the anime by number; null: not on the list */
    public function __construct(private array $known = [])
    {
    }

    public function list(): HttpAnimeList
    {
        return new HttpAnimeList($this->api());
    }

    public function calendar(): HttpSeasonCalendar
    {
        return new HttpSeasonCalendar($this->api());
    }

    public function catalog(): HttpAnimeCatalog
    {
        return new HttpAnimeCatalog($this->api());
    }

    private function api(): MyAnimeListApi
    {
        $clock = new class implements ClockInterface {
            public function now(): DateTimeImmutable
            {
                return new DateTimeImmutable('2026-12-16T12:00:00Z');
            }
        };
        $connections = new Connections(new MockHttpClient(function (): MockResponse {
            ++$this->tokensAsked;

            return $this->noToken ?? self::json([
                'kind' => 'oauth2',
                'accessToken' => "token-$this->tokensAsked",
                'expiresAt' => '2026-12-16T13:00:00.000Z',
                'scopes' => ['write:users'],
            ]);
        }), 'service-token', $clock);

        return new MyAnimeListApi(new MockHttpClient($this->answer(...)), $connections);
    }

    /** @param array<string, mixed> $options */
    private function answer(string $method, string $url, array $options): MockResponse
    {
        $path = substr($url, strlen('https://api.myanimelist.net/v2'));
        $body = is_string($options['body'] ?? null) ? $options['body'] : '';
        $headers = is_array($options['normalized_headers'] ?? null) ? $options['normalized_headers'] : [];
        $authorization = is_array($headers['authorization'] ?? null) ? $headers['authorization'] : [];
        $this->requests[] = [
            $method,
            $path,
            $body,
            is_string($authorization[0] ?? null) ? $authorization[0] : '',
        ];
        $given = array_shift($this->answers);
        if ($given !== null) {
            return $given;
        }
        $id = (int) explode('/', $path)[2];
        if (!array_key_exists($id, $this->known)) {
            return self::json(['message' => '', 'error' => 'not_found'], 404);
        }
        if ($method === 'PATCH') {
            parse_str($body, $form);
            $this->known[$id] = is_string($form['status'] ?? null) ? $form['status'] : null;

            return self::json(self::listStatus($this->known[$id]));
        }
        $status = $this->known[$id];

        return self::json(['id' => $id, 'title' => 'Harbor Stars']
            + ($status === null ? [] : ['my_list_status' => self::listStatus($status)]));
    }

    /** @return array<string, mixed> */
    private static function listStatus(?string $status): array
    {
        return [
            'status' => $status,
            'score' => 0,
            'num_episodes_watched' => 0,
            'is_rewatching' => false,
            'updated_at' => '2026-12-16T12:00:00+00:00',
        ];
    }

    /** @param array<string, mixed> $body */
    public static function json(array $body, int $status = 200): MockResponse
    {
        return new MockResponse(json_encode($body), ['http_code' => $status]);
    }
}
