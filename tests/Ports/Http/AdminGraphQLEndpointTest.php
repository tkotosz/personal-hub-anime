<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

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
use App\Application\MakeDeck\Data\SortedList;
use App\Application\MakeDeck\MakeDeck;
use App\Application\PassAnime\PassAnime;
use App\Application\PlanAnime\Data\Planned;
use App\Application\PlanAnime\PlanAnime;
use App\Application\ShowDeck\Data\DealtDeck;
use App\Application\ShowDeck\ShowDeck;
use App\Application\ShowDecks\Data\DeckList;
use App\Application\ShowDecks\ShowDecks;
use App\Application\ShowListEntry\Data\Found;
use App\Application\ShowListEntry\ShowListEntry;
use App\Application\ShowSeason\Data\ChosenSeason;
use App\Application\ShowSeason\Data\SeasonDeck;
use App\Application\ShowSeason\ShowSeason;
use App\Domain\AccountNotReady;
use App\Domain\AnimeDeck;
use App\Domain\InvalidAnimeId;
use App\Domain\InvalidDeck;
use App\Domain\InvalidTitles;
use App\Domain\ListEntry;
use App\Domain\ListStatus;
use App\Domain\ListUnavailable;
use App\Domain\NewDeck;
use App\Domain\NoSuchAnime;
use App\Domain\NoSuchDeck;
use App\Domain\SeasonAnime;
use App\Presentation\Http\GraphQL\AdminGraphQLEndpoint;
use App\Tests\Support\Made;
use App\Tests\TestContainer;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Safe\DateTimeImmutable;
use Tkotosz\Container\Container;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\DomainError;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/** The GraphQL endpoint on requests, stand-ins in place of its use cases: the translation both ways. */
final class AdminGraphQLEndpointTest extends TestCase
{
    private const string PLAN = 'mutation { planAnime(malId: "101") '
        . '{ entry { malId status } added userErrors { path code message } } }';
    private const string ENTRY = '{ animeListEntry(malId: "101") { entry { malId status } userErrors { code } } }';

    public function testAnAnimeIsPlanned(): void
    {
        $plan = StandIn::giving(new Planned(new ListEntry(Made::anime('101'), ListStatus::PlanToWatch), true));

        self::assertSame(['data' => ['planAnime' => [
            'entry' => ['malId' => '101', 'status' => 'PLAN_TO_WATCH'],
            'added' => true,
            'userErrors' => [],
        ]]], self::ask(self::PLAN, [PlanAnime::class => $plan]));
        self::assertEquals(new ChosenAnime('101'), $plan->received());
    }

    /** @return iterable<string, array{DomainError, string, string}> */
    public static function problems(): iterable
    {
        yield 'no number' => [new InvalidAnimeId(), 'INVALID', 'This is no number of an anime at MyAnimeList.'];
        yield 'no such anime' => [new NoSuchAnime(), 'NOT_FOUND', 'MyAnimeList has no such anime.'];
        yield 'not connected' => [
            new AccountNotReady(),
            'NOT_CONNECTED',
            'Connect your MyAnimeList account on the Connections screen and grant it to anime.',
        ];
        yield 'away' => [
            new ListUnavailable('MyAnimeList did not answer'),
            'UNAVAILABLE',
            'MyAnimeList did not answer. Try again later.',
        ];
    }

    #[DataProvider('problems')]
    public function testAProblemIsAUserError(DomainError $problem, string $code, string $message): void
    {
        self::assertSame(['data' => ['planAnime' => [
            'entry' => null,
            'added' => false,
            'userErrors' => [['path' => ['malId'], 'code' => $code, 'message' => $message]],
        ]]], self::ask(self::PLAN, [PlanAnime::class => StandIn::giving($problem)]));
        self::assertSame(['data' => ['animeListEntry' => [
            'entry' => null,
            'userErrors' => [['code' => $code]],
        ]]], self::ask(self::ENTRY, [ShowListEntry::class => StandIn::giving($problem)]));
    }

    /** @return iterable<string, array{ListStatus, string}> */
    public static function statuses(): iterable
    {
        foreach (ListStatus::cases() as $status) {
            yield $status->value => [$status, strtoupper($status->value)];
        }
    }

    #[DataProvider('statuses')]
    public function testAnEntryIsShown(ListStatus $status, string $shown): void
    {
        $show = StandIn::giving(new Found(new ListEntry(Made::anime('101'), $status)));

        self::assertSame(['data' => ['animeListEntry' => [
            'entry' => ['malId' => '101', 'status' => $shown],
            'userErrors' => [],
        ]]], self::ask(self::ENTRY, [ShowListEntry::class => $show]));
        self::assertEquals(new ChosenAnime('101'), $show->received());
    }

    public function testAnAnimeNotOnTheListHasNoEntry(): void
    {
        self::assertSame(
            ['data' => ['animeListEntry' => ['entry' => null, 'userErrors' => []]]],
            self::ask(self::ENTRY, [ShowListEntry::class => StandIn::giving(new Found(null))]),
        );
    }

    public function testASeasonIsShown(): void
    {
        $full = new SeasonAnime(
            Made::anime('101'),
            'Harbor Stars',
            'Hoshi no Minato',
            'tv',
            '2027-01-08',
            Made::season('winter 2027'),
            1234,
            false,
            12,
            7.5,
            'manga',
            'A harbor.',
            'https://pictures.example/l.jpg',
            ['Studio Pier'],
            ['Drama'],
        );
        $show = StandIn::giving(
            new SeasonDeck(Made::season('winter 2027'), [$full], [Made::seasonAnime('102', 'Night Tram')]),
        );

        self::assertSame(['data' => ['animeSeason' => [
            'season' => ['year' => 2027, 'name' => 'WINTER'],
            'toDecide' => [[
                'malId' => '101',
                'title' => 'Harbor Stars',
                'originalTitle' => 'Hoshi no Minato',
                'format' => 'tv',
                'startsOn' => '2027-01-08',
                'episodes' => 12,
                'score' => 7.5,
                'members' => 1234,
                'source' => 'manga',
                'synopsis' => 'A harbor.',
                'studios' => ['Studio Pier'],
                'genres' => ['Drama'],
                'cover' => 'https://pictures.example/l.jpg',
                'url' => 'https://myanimelist.net/anime/101',
                'isOnList' => false,
            ]],
            'passed' => [['title' => 'Night Tram', 'startsOn' => null, 'episodes' => null, 'studios' => []]],
            'userErrors' => [],
        ]]], self::ask('{ animeSeason { season { year name } toDecide { malId title originalTitle format startsOn'
            . ' episodes score members source synopsis studios genres cover url isOnList }'
            . ' passed { title startsOn episodes studios } userErrors { code } } }', [ShowSeason::class => $show]));
        self::assertSame(ChosenSeason::Next, $show->received());
    }

    public function testThisSeasonCanBeAskedForAndMayNotCome(): void
    {
        $show = StandIn::giving(new AccountNotReady());

        self::assertSame(
            ['data' => ['animeSeason' => [
                'season' => null,
                'toDecide' => [],
                'userErrors' => [['path' => null, 'code' => 'NOT_CONNECTED']],
            ]]],
            self::ask(
                '{ animeSeason(season: THIS) { season { year } toDecide { malId } userErrors { path code } } }',
                [ShowSeason::class => $show],
            ),
        );
        self::assertSame(ChosenSeason::This, $show->received());
    }

    /** @return iterable<string, array{class-string}> */
    public static function passing(): iterable
    {
        yield 'passAnime' => [PassAnime::class];
        yield 'bringBackAnime' => [BringBackAnime::class];
    }

    /** @param class-string $useCase */
    #[DataProvider('passing')]
    public function testAnAnimeIsPassedOnAndBroughtBack(string $useCase): void
    {
        $field = (string) $this->dataName();
        $query = "mutation { $field(malId: \"101\") { malId userErrors { path code } } }";
        $done = StandIn::giving(Made::anime('101'));

        self::assertSame(
            ['data' => [$field => ['malId' => '101', 'userErrors' => []]]],
            self::ask($query, [$useCase => $done]),
        );
        self::assertEquals(new ChosenAnime('101'), $done->received());
        self::assertSame(
            ['data' => [$field => ['malId' => null, 'userErrors' => [['path' => ['malId'], 'code' => 'INVALID']]]]],
            self::ask($query, [$useCase => StandIn::giving(new InvalidAnimeId())]),
        );
    }

    public function testTitlesAreSearched(): void
    {
        $find = StandIn::giving(new FoundAnime([
            new TitleFound(Made::title('Harbor'), [Made::seasonAnime('101', 'Harbor Stars', isListed: true)]),
            new TitleFound(Made::title('Paper Moon'), []),
        ]));
        $query = '{ animeSearch(titles: ["Harbor", "Paper Moon"]) '
            . '{ titles { title matches { malId title isOnList } } userErrors { path code message } } }';

        self::assertSame(['data' => ['animeSearch' => [
            'titles' => [
                ['title' => 'Harbor', 'matches' => [
                    ['malId' => '101', 'title' => 'Harbor Stars', 'isOnList' => true],
                ]],
                ['title' => 'Paper Moon', 'matches' => []],
            ],
            'userErrors' => [],
        ]]], self::ask($query, [FindAnime::class => $find]));
        self::assertEquals(new WantedTitles(['Harbor', 'Paper Moon']), $find->received());
        self::assertSame(['data' => ['animeSearch' => [
            'titles' => [],
            'userErrors' => [['path' => ['titles'], 'code' => 'INVALID', 'message' => 'Too many.']],
        ]]], self::ask($query, [FindAnime::class => StandIn::giving(new InvalidTitles('Too many.'))]));
    }

    public function testTheDecksAreShown(): void
    {
        self::assertSame(['data' => ['animeDecks' => [[
            'id' => 'deck-1',
            'name' => 'Top 3',
            'source' => 'https://videos.example/1',
            'madeAt' => '2026-12-25T18:30:00.000Z',
            'left' => 1,
        ]]]], self::ask('{ animeDecks { id name source madeAt left } }', [
            ShowDecks::class => StandIn::giving(new DeckList([self::deck()])),
        ]));
    }

    public function testADeckIsShown(): void
    {
        $show = StandIn::giving(new DealtDeck(
            self::deck(),
            [Made::seasonAnime('101', 'Harbor Stars')],
            [Made::seasonAnime('102', 'Night Tram')],
        ));
        $query = '{ animeDeck(id: "deck-1") { deck { name } toDecide { malId } passed { malId } '
            . 'userErrors { path code } } }';

        self::assertSame(['data' => ['animeDeck' => [
            'deck' => ['name' => 'Top 3'],
            'toDecide' => [['malId' => '101']],
            'passed' => [['malId' => '102']],
            'userErrors' => [],
        ]]], self::ask($query, [ShowDeck::class => $show]));
        self::assertEquals(new ChosenDeck('deck-1'), $show->received());
        $nothing = ['deck' => null, 'toDecide' => [], 'passed' => []];
        self::assertSame(
            ['data' => ['animeDeck' => $nothing + ['userErrors' => [['path' => ['id'], 'code' => 'NOT_FOUND']]]]],
            self::ask($query, [ShowDeck::class => StandIn::giving(new NoSuchDeck())]),
        );
        self::assertSame(
            ['data' => ['animeDeck' => $nothing + ['userErrors' => [['path' => null, 'code' => 'UNAVAILABLE']]]]],
            self::ask($query, [ShowDeck::class => StandIn::giving(new ListUnavailable('Away'))]),
        );
    }

    public function testADeckIsMade(): void
    {
        $wanted = NewDeck::from('Top 3', null, ['101']);
        self::assertInstanceOf(NewDeck::class, $wanted);
        $make = StandIn::giving(new DeckMade(self::deck(), new SortedList(
            $wanted,
            [Made::seasonAnime('101', 'Harbor Stars')],
            [Made::seasonAnime('103', 'Paper Moon')],
            [Made::seasonAnime('104', 'Iron Garden')],
            [Made::anime('999')],
        )));
        $query = 'mutation { makeAnimeDeck(input: {name: "Top 3", source: "https://videos.example/1", '
            . 'malIds: ["101", "999"]}) { deck { id } toDecide { title } onList { title } passed { title } notFound '
            . 'userErrors { path code message } } }';

        self::assertSame(['data' => ['makeAnimeDeck' => [
            'deck' => ['id' => 'deck-1'],
            'toDecide' => [['title' => 'Harbor Stars']],
            'onList' => [['title' => 'Paper Moon']],
            'passed' => [['title' => 'Iron Garden']],
            'notFound' => ['999'],
            'userErrors' => [],
        ]]], self::ask($query, [MakeDeck::class => $make]));
        self::assertEquals(new DeckToMake('Top 3', 'https://videos.example/1', ['101', '999']), $make->received());
        self::assertSame(['data' => ['makeAnimeDeck' => [
            'deck' => null,
            'toDecide' => [],
            'onList' => [],
            'passed' => [],
            'notFound' => [],
            'userErrors' => [['path' => ['input', 'name'], 'code' => 'INVALID', 'message' => 'No name.']],
        ]]], self::ask($query, [MakeDeck::class => StandIn::giving(new InvalidDeck('name', 'No name.'))]));
    }

    public function testADeckIsDeleted(): void
    {
        $delete = StandIn::giving(self::deck());
        $query = 'mutation { deleteAnimeDeck(id: "deck-1") { id userErrors { path code } } }';

        self::assertSame(
            ['data' => ['deleteAnimeDeck' => ['id' => 'deck-1', 'userErrors' => []]]],
            self::ask($query, [DeleteDeck::class => $delete]),
        );
        self::assertEquals(new ChosenDeck('deck-1'), $delete->received());
        self::assertSame(
            ['data' => ['deleteAnimeDeck' => ['id' => null, 'userErrors' => [
                ['path' => ['id'], 'code' => 'NOT_FOUND'],
            ]]]],
            self::ask($query, [DeleteDeck::class => StandIn::giving(new NoSuchDeck())]),
        );
    }

    public function testAStepThatThrewIsAGraphQLError(): void
    {
        $broken = StandIn::giving(new BrokenPipe(new RuntimeException('Down'), 'step'));

        self::assertArrayHasKey('errors', self::ask(self::PLAN, [PlanAnime::class => $broken]));
        self::assertArrayHasKey('errors', self::ask(self::ENTRY, [ShowListEntry::class => $broken]));
        self::assertArrayHasKey('errors', self::ask('{ animeSeason { season { year } } }', [
            ShowSeason::class => $broken,
        ]));
        self::assertArrayHasKey('errors', self::ask('mutation { passAnime(malId: "101") { malId } }', [
            PassAnime::class => $broken,
        ]));
        foreach (
            [
                FindAnime::class => '{ animeSearch(titles: ["x"]) { titles { title } } }',
                ShowDecks::class => '{ animeDecks { id } }',
                ShowDeck::class => '{ animeDeck(id: "1") { deck { id } } }',
                MakeDeck::class => 'mutation { makeAnimeDeck(input: {name: "x", malIds: []}) { deck { id } } }',
                DeleteDeck::class => 'mutation { deleteAnimeDeck(id: "1") { id } }',
            ] as $useCase => $query
        ) {
            self::assertArrayHasKey('errors', self::ask($query, [$useCase => $broken]), $useCase);
        }
    }

    private static function deck(): AnimeDeck
    {
        return new AnimeDeck(
            'deck-1',
            'Top 3',
            'https://videos.example/1',
            new DateTimeImmutable('2026-12-25T18:30:00Z'),
            [Made::anime('101'), Made::anime('102')],
            [Made::anime('101')],
        );
    }

    /**
     * @param array<class-string, StandIn> $useCases
     * @return array<array-key, mixed>
     */
    private static function ask(string $query, array $useCases): array
    {
        // the resolvers run the use cases through the container's Pipelines: the stand-ins go there
        $container = TestContainer::create([
            Pipelines::class => static fn (Container $c): Pipelines => new Pipelines($c)->with($useCases),
        ]);
        $endpoint = $container->get(Pipelines::class)->resolve(AdminGraphQLEndpoint::class);
        $answer = $endpoint(Requests::json('/graphql/admin', ['query' => $query]));
        if ($answer instanceof NotAccepted) {
            throw new LogicException('The endpoint did not take the request');
        }
        $json = Responses::json($answer);
        self::assertIsArray($json);

        return $json;
    }
}
