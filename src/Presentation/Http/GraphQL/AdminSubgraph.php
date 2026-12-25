<?php

declare(strict_types=1);

namespace App\Presentation\Http\GraphQL;

use App\Application\ChosenAnime;
use App\Application\PlanAnime\Data\Planned;
use App\Application\PlanAnime\PlanAnime;
use App\Application\ShowListEntry\Data\Found;
use App\Application\ShowListEntry\ShowListEntry;
use App\Domain\AccountNotReady;
use App\Domain\InvalidAnimeId;
use App\Domain\ListEntry;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;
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
                'Mutation.planAnime' => fn (mixed $root, array $args): array => $this->plan(self::chosen($args)),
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

    /** @return array{malId: string, status: string}|null */
    private static function shown(?ListEntry $entry): ?array
    {
        // the schema's names are MyAnimeList's in capitals
        return $entry === null
            ? null
            : ['malId' => $entry->anime->asString(), 'status' => strtoupper($entry->status->value)];
    }

    /** @return array{path: list<string>, code: string, message: string} */
    private static function problem(InvalidAnimeId|NoSuchAnime|AccountNotReady|ListUnavailable $problem): array
    {
        [$code, $message] = match (true) {
            $problem instanceof InvalidAnimeId => ['INVALID', 'This is no number of an anime at MyAnimeList.'],
            $problem instanceof NoSuchAnime => ['NOT_FOUND', 'MyAnimeList has no such anime.'],
            $problem instanceof AccountNotReady => [
                'NOT_CONNECTED',
                'Connect your MyAnimeList account on the Connections screen and grant it to anime.',
            ],
            $problem instanceof ListUnavailable => ['UNAVAILABLE', "$problem->reason. Try again later."],
        };

        return ['path' => ['malId'], 'code' => $code, 'message' => $message];
    }

    /** @param array<string, mixed> $args */
    private static function chosen(array $args): ChosenAnime
    {
        return new ChosenAnime(is_string($args['malId'] ?? null) ? $args['malId'] : '');
    }
}
