<?php

declare(strict_types=1);

namespace App\Presentation\Http\GraphQL;

use App\Application\BringBackAnime\BringBackAnime;
use App\Application\ChosenAnime;
use App\Application\PassAnime\PassAnime;
use App\Application\PlanAnime\Data\Planned;
use App\Application\PlanAnime\PlanAnime;
use App\Application\ShowListEntry\Data\Found;
use App\Application\ShowListEntry\ShowListEntry;
use App\Application\ShowSeason\Data\ChosenSeason;
use App\Application\ShowSeason\Data\SeasonDeck;
use App\Application\ShowSeason\ShowSeason;
use App\Domain\AccountNotReady;
use App\Domain\AnimeId;
use App\Domain\InvalidAnimeId;
use App\Domain\ListEntry;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;
use App\Domain\SeasonAnime;
use RuntimeException;
use Tkotosz\GraphQLFederation\Subgraph;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipelines;

use function Safe\file_get_contents;

/**
 * The admin GraphQL subgraph (`schema/admin.graphql`, a Federation v2 subgraph), its fields resolved by running
 * a use case. Expected problems, MyAnimeList not answering among them, come back as `userErrors`; a step that
 * threw (a `BrokenPipe`) is a GraphQL error, as the conventions say.
 */
final class AdminSubgraph
{
    private ?Subgraph $subgraph = null;

    public function __construct(private readonly Pipelines $pipelines)
    {
    }

    public function subgraph(): Subgraph
    {
        return $this->subgraph ??= new Subgraph(
            sdl: file_get_contents(dirname(__DIR__, 4) . '/schema/admin.graphql'),
            resolvers: [
                'Query.animeListEntry' => fn (mixed $root, array $args): array => $this->entry(self::chosen($args)),
                'Query.animeSeason' => fn (mixed $root, array $args): array => $this->season(
                    ($args['season'] ?? null) === 'THIS' ? ChosenSeason::This : ChosenSeason::Next,
                ),
                'Mutation.planAnime' => fn (mixed $root, array $args): array => $this->plan(self::chosen($args)),
                'Mutation.passAnime' => fn (mixed $root, array $args): array
                    => self::changed($this->pipelines->run(PassAnime::class, self::chosen($args))),
                'Mutation.bringBackAnime' => fn (mixed $root, array $args): array
                    => self::changed($this->pipelines->run(BringBackAnime::class, self::chosen($args))),
            ],
        );
    }

    /** @return array<string, mixed> */
    private function entry(ChosenAnime $anime): array
    {
        $found = $this->pipelines->run(ShowListEntry::class, $anime);

        return match (true) {
            $found instanceof Found => ['entry' => self::shown($found->entry), 'userErrors' => []],
            $found instanceof BrokenPipe => throw new RuntimeException('The list was not read', 0, $found->exception),
            default => ['entry' => null, 'userErrors' => [self::problem($found)]],
        };
    }

    /** @return array<string, mixed> */
    private function plan(ChosenAnime $anime): array
    {
        $planned = $this->pipelines->run(PlanAnime::class, $anime);

        return match (true) {
            $planned instanceof Planned => [
                'entry' => self::shown($planned->entry),
                'added' => $planned->added,
                'userErrors' => [],
            ],
            $planned instanceof BrokenPipe => throw new RuntimeException(
                'The anime was not planned',
                0,
                $planned->exception,
            ),
            default => ['entry' => null, 'added' => false, 'userErrors' => [self::problem($planned)]],
        };
    }

    /** @return array<string, mixed> */
    private function season(ChosenSeason $season): array
    {
        $deck = $this->pipelines->run(ShowSeason::class, $season);

        return match (true) {
            $deck instanceof SeasonDeck => [
                'season' => ['year' => $deck->season->year, 'name' => strtoupper($deck->season->name->value)],
                'toDecide' => array_map(self::card(...), $deck->toDecide),
                'passed' => array_map(self::card(...), $deck->passed),
                'userErrors' => [],
            ],
            $deck instanceof BrokenPipe => throw new RuntimeException('The season was not read', 0, $deck->exception),
            default => [
                'season' => null,
                'toDecide' => [],
                'passed' => [],
                'userErrors' => [self::problem($deck, null)],
            ],
        };
    }

    /** @return array<string, mixed> what passing on an anime and bringing one back answer */
    private static function changed(AnimeId|InvalidAnimeId|BrokenPipe $done): array
    {
        return match (true) {
            $done instanceof AnimeId => ['malId' => $done->asString(), 'userErrors' => []],
            $done instanceof BrokenPipe => throw new RuntimeException('Nothing was changed', 0, $done->exception),
            default => ['malId' => null, 'userErrors' => [self::problem($done)]],
        };
    }

    /** @return array<string, mixed> */
    private static function card(SeasonAnime $anime): array
    {
        return [
            'malId' => $anime->id->asString(),
            'title' => $anime->title,
            'originalTitle' => $anime->originalTitle,
            'format' => $anime->format,
            'startsOn' => $anime->startsOn,
            'episodes' => $anime->episodes,
            'score' => $anime->score,
            'members' => $anime->members,
            'source' => $anime->source,
            'synopsis' => $anime->synopsis,
            'studios' => $anime->studios,
            'genres' => $anime->genres,
            'cover' => $anime->cover,
            'url' => "https://myanimelist.net/anime/{$anime->id->asString()}",
        ];
    }

    /** @return array{malId: string, status: string}|null */
    private static function shown(?ListEntry $entry): ?array
    {
        // the schema's names are MyAnimeList's in capitals
        return $entry === null
            ? null
            : ['malId' => $entry->anime->asString(), 'status' => strtoupper($entry->status->value)];
    }

    /**
     * @param string|null $argument the argument it is about
     * @return array{path: list<string>|null, code: string, message: string}
     */
    private static function problem(
        InvalidAnimeId|NoSuchAnime|AccountNotReady|ListUnavailable $problem,
        ?string $argument = 'malId',
    ): array {
        [$code, $message] = match (true) {
            $problem instanceof InvalidAnimeId => ['INVALID', 'This is no number of an anime at MyAnimeList.'],
            $problem instanceof NoSuchAnime => ['NOT_FOUND', 'MyAnimeList has no such anime.'],
            $problem instanceof AccountNotReady => [
                'NOT_CONNECTED',
                'Connect your MyAnimeList account on the Connections screen and grant it to anime.',
            ],
            $problem instanceof ListUnavailable => ['UNAVAILABLE', "$problem->reason. Try again later."],
        };

        return ['path' => $argument === null ? null : [$argument], 'code' => $code, 'message' => $message];
    }

    /** @param array<string, mixed> $args */
    private static function chosen(array $args): ChosenAnime
    {
        return new ChosenAnime(is_string($args['malId'] ?? null) ? $args['malId'] : '');
    }
}
