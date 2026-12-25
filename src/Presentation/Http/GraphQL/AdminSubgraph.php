<?php

declare(strict_types=1);

namespace App\Presentation\Http\GraphQL;

use App\Application\BringBackAnime\BringBackAnime;
use App\Application\ChosenAnime;
use App\Application\ChosenDeck;
use App\Application\DeleteDeck\DeleteDeck;
use App\Application\FindAnime\Data\FoundAnime;
use App\Application\FindAnime\Data\TitleFound;
use App\Application\FindAnime\Data\WantedTitles;
use App\Application\FindAnime\FindAnime;
use App\Application\MakeDeck\Data\DeckMade;
use App\Application\MakeDeck\Data\DeckToMake;
use App\Application\MakeDeck\MakeDeck;
use App\Application\PassAnime\PassAnime;
use App\Application\PlanAnime\Data\Planned;
use App\Application\PlanAnime\PlanAnime;
use App\Application\ShowDeck\Data\DealtDeck;
use App\Application\ShowDeck\ShowDeck;
use App\Application\ShowDecks\Data\DeckList;
use App\Application\ShowDecks\Data\OpenDecks;
use App\Application\ShowDecks\ShowDecks;
use App\Application\ShowListEntry\Data\Found;
use App\Application\ShowListEntry\ShowListEntry;
use App\Application\ShowSeason\Data\ChosenSeason;
use App\Application\ShowSeason\Data\SeasonDeck;
use App\Application\ShowSeason\ShowSeason;
use App\Domain\AccountNotReady;
use App\Domain\AnimeDeck;
use App\Domain\AnimeId;
use App\Domain\InvalidAnimeId;
use App\Domain\InvalidDeck;
use App\Domain\InvalidTitles;
use App\Domain\ListEntry;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;
use App\Domain\NoSuchDeck;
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
                'Query.animeSearch' => fn (mixed $root, array $args): array
                    => $this->search(new WantedTitles(self::texts($args['titles'] ?? null))),
                'Query.animeDecks' => fn (mixed $root, array $args): array => $this->decks(),
                'Query.animeDeck' => fn (mixed $root, array $args): array => $this->deck(self::chosenDeck($args)),
                'Mutation.makeAnimeDeck' => fn (mixed $root, array $args): array => $this->make(self::toMake($args)),
                'Mutation.deleteAnimeDeck' => fn (mixed $root, array $args): array
                    => $this->delete(self::chosenDeck($args)),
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

    /** @return array<string, mixed> */
    private function search(WantedTitles $titles): array
    {
        $found = $this->pipelines->run(FindAnime::class, $titles);

        return match (true) {
            $found instanceof FoundAnime => [
                'titles' => array_map(static fn (TitleFound $one): array => [
                    'title' => $one->title->asString(),
                    'matches' => array_map(self::card(...), $one->anime),
                ], $found->titles),
                'userErrors' => [],
            ],
            $found instanceof BrokenPipe => throw new RuntimeException('Nothing was searched', 0, $found->exception),
            default => ['titles' => [], 'userErrors' => [self::problem($found, 'titles')]],
        };
    }

    /** @return list<array<string, mixed>> */
    private function decks(): array
    {
        $list = $this->pipelines->run(ShowDecks::class, OpenDecks::All);

        return $list instanceof DeckList
            ? array_map(self::deckShown(...), $list->decks)
            : throw new RuntimeException('The decks were not read', 0, $list->exception);
    }

    /** @return array<string, mixed> */
    private function deck(ChosenDeck $chosen): array
    {
        $deck = $this->pipelines->run(ShowDeck::class, $chosen);

        return match (true) {
            $deck instanceof DealtDeck => [
                'deck' => self::deckShown($deck->deck),
                'toDecide' => array_map(self::card(...), $deck->toDecide),
                'passed' => array_map(self::card(...), $deck->passed),
                'userErrors' => [],
            ],
            $deck instanceof BrokenPipe => throw new RuntimeException('The deck was not read', 0, $deck->exception),
            default => [
                'deck' => null,
                'toDecide' => [],
                'passed' => [],
                'userErrors' => [self::problem($deck, $deck instanceof NoSuchDeck ? 'id' : null)],
            ],
        };
    }

    /** @return array<string, mixed> */
    private function make(DeckToMake $command): array
    {
        $made = $this->pipelines->run(MakeDeck::class, $command);
        if ($made instanceof BrokenPipe) {
            throw new RuntimeException('The deck was not made', 0, $made->exception);
        }
        $list = $made instanceof DeckMade ? $made->list : null;

        return [
            'deck' => $made instanceof DeckMade && $made->deck !== null ? self::deckShown($made->deck) : null,
            'toDecide' => array_map(self::card(...), $list->toDecide ?? []),
            'onList' => array_map(self::card(...), $list->listed ?? []),
            'passed' => array_map(self::card(...), $list->passed ?? []),
            'notFound' => array_map(static fn (AnimeId $id): string => $id->asString(), $list->unknown ?? []),
            'userErrors' => $made instanceof DeckMade ? [] : [self::problem($made, null)],
        ];
    }

    /** @return array<string, mixed> */
    private function delete(ChosenDeck $chosen): array
    {
        $deleted = $this->pipelines->run(DeleteDeck::class, $chosen);

        return match (true) {
            $deleted instanceof AnimeDeck => ['id' => $deleted->id, 'userErrors' => []],
            $deleted instanceof BrokenPipe => throw new RuntimeException(
                'The deck was not deleted',
                0,
                $deleted->exception,
            ),
            default => ['id' => null, 'userErrors' => [self::problem($deleted, 'id')]],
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
            'isOnList' => $anime->isListed,
        ];
    }

    /** @return array<string, mixed> */
    private static function deckShown(AnimeDeck $deck): array
    {
        return [
            'id' => $deck->id,
            'name' => $deck->name,
            'source' => $deck->source,
            'madeAt' => $deck->madeAt->format('Y-m-d\TH:i:s.v\Z'),
            'left' => count($deck->undecided),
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
        InvalidAnimeId|NoSuchAnime|InvalidTitles|InvalidDeck|NoSuchDeck|AccountNotReady|ListUnavailable $problem,
        ?string $argument = 'malId',
    ): array {
        if ($problem instanceof InvalidDeck) {
            return ['path' => ['input', $problem->field], 'code' => 'INVALID', 'message' => $problem->reason];
        }
        [$code, $message] = match (true) {
            $problem instanceof InvalidAnimeId => ['INVALID', 'This is no number of an anime at MyAnimeList.'],
            $problem instanceof NoSuchAnime => ['NOT_FOUND', 'MyAnimeList has no such anime.'],
            $problem instanceof InvalidTitles => ['INVALID', $problem->reason],
            $problem instanceof NoSuchDeck => ['NOT_FOUND', 'There is no such deck (any more).'],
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

    /** @param array<string, mixed> $args */
    private static function chosenDeck(array $args): ChosenDeck
    {
        return new ChosenDeck(is_string($args['id'] ?? null) ? $args['id'] : '');
    }

    /** @param array<string, mixed> $args */
    private static function toMake(array $args): DeckToMake
    {
        $input = is_array($args['input'] ?? null) ? $args['input'] : [];

        return new DeckToMake(
            is_string($input['name'] ?? null) ? $input['name'] : '',
            is_string($input['source'] ?? null) ? $input['source'] : null,
            self::texts($input['malIds'] ?? null),
        );
    }

    /** @return list<string> */
    private static function texts(mixed $texts): array
    {
        return array_values(array_filter(is_array($texts) ? $texts : [], is_string(...)));
    }
}
