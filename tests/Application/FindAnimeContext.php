<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\FindAnime\Data\FoundAnime;
use App\Application\FindAnime\Data\WantedTitles;
use App\Application\FindAnime\FindAnime;
use App\Domain\InvalidTitles;
use App\Tests\Support\Made;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the FindAnime use case (features/find_anime.feature). */
final class FindAnimeContext implements Context
{
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('the titles :titles are searched')]
    public function theTitlesAreSearched(string $titles): void
    {
        $this->search(explode(', ', $titles));
    }

    #[When('/^(no titles|26 titles|empty words) are searched$/')]
    public function titlesThatCannotBeSearched(string $what): void
    {
        $this->search(match ($what) {
            'no titles' => [],
            '26 titles' => array_fill(0, 26, 'Harbor Stars'),
            default => ['Harbor Stars', ' '],
        });
    }

    #[Then('/^"([^"]+)" may be "([^"]+)"$/')]
    public function mayBe(string $title, string $anime): void
    {
        Assert::same($this->foundFor($title), $anime);
    }

    #[Then('nothing is found for :title')]
    public function nothingIsFoundFor(string $title): void
    {
        Assert::same($this->foundFor($title), '');
    }

    #[Then('the titles are refused')]
    public function theTitlesAreRefused(): void
    {
        Assert::isInstanceOf($this->lastResult->value, InvalidTitles::class);
    }

    /** @param list<string> $titles */
    private function search(array $titles): void
    {
        $this->lastResult->value = $this->pipelines->run(FindAnime::class, new WantedTitles($titles));
    }

    private function foundFor(string $title): string
    {
        Assert::isInstanceOf($this->lastResult->value, FoundAnime::class);
        foreach ($this->lastResult->value->titles as $found) {
            if ($found->title->asString() === $title) {
                return Made::titles($found->anime);
            }
        }

        return "$title was not searched";
    }
}
