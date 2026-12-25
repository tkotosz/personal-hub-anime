<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ShowSeason\Data\ChosenSeason;
use App\Application\ShowSeason\Data\SeasonDeck;
use App\Application\ShowSeason\ShowSeason;
use App\Domain\SeasonAnime;
use App\Infrastructure\InMemory\InMemorySeasonCalendar;
use App\Tests\Support\Made;
use App\Tests\Support\TestClock;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the ShowSeason use case (features/show_season.feature); passing on anime is checked with them too. */
final class ShowSeasonContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemorySeasonCalendar $calendar,
        private readonly TestClock $clock,
        private readonly LastResult $lastResult,
    ) {
    }

    #[Given('it is :day')]
    public function itIs(string $day): void
    {
        $this->clock->set($day);
    }

    #[Given('these anime are in the season :season')]
    public function theseAnimeAreInTheSeason(string $season, TableNode $anime): void
    {
        foreach ($anime->getHash() as $row) {
            $this->calendar->know(Made::season($season), Made::seasonAnime(
                $row['id'],
                $row['title'],
                $row['format'],
                $row['starts in'] === '' ? null : Made::season($row['starts in']),
                (int) $row['members'],
                $row['list'] !== '',
            ));
        }
    }

    #[When('the owner opens the next season')]
    public function theOwnerOpensTheNextSeason(): void
    {
        $this->lastResult->value = $this->pipelines->run(ShowSeason::class, ChosenSeason::Next);
    }

    #[When('the owner opens this season')]
    public function theOwnerOpensThisSeason(): void
    {
        $this->lastResult->value = $this->pipelines->run(ShowSeason::class, ChosenSeason::This);
    }

    #[Then('the season is :season')]
    public function theSeasonIs(string $season): void
    {
        Assert::true($this->deck()->season->equals(Made::season($season)));
    }

    #[Then('the anime to decide are :titles')]
    public function theAnimeToDecideAre(string $titles): void
    {
        Assert::same(self::titles($this->deck()->toDecide), $titles);
    }

    #[Then('the anime passed on are :titles')]
    public function theAnimePassedOnAre(string $titles): void
    {
        Assert::same(self::titles($this->deck()->passed), $titles);
    }

    #[Then('none is passed on')]
    public function noneIsPassedOn(): void
    {
        Assert::same(self::titles($this->deck()->passed), '');
    }

    private function deck(): SeasonDeck
    {
        Assert::isInstanceOf($this->lastResult->value, SeasonDeck::class);

        return $this->lastResult->value;
    }

    /** @param list<SeasonAnime> $anime */
    private static function titles(array $anime): string
    {
        return implode(', ', array_map(static fn (SeasonAnime $one): string => $one->title, $anime));
    }
}
