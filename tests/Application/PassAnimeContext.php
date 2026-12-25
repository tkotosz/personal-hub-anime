<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\BringBackAnime\BringBackAnime;
use App\Application\ChosenAnime;
use App\Application\PassAnime\PassAnime;
use App\Domain\InvalidAnimeId;
use App\Domain\PassedAnime;
use App\Tests\Support\Made;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the use cases PassAnime and BringBackAnime (features/pass_anime.feature). */
final class PassAnimeContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly PassedAnime $passed,
        private readonly LastResult $lastResult,
    ) {
    }

    #[Given('the owner passed on the anime :id')]
    public function theOwnerPassedOn(string $id): void
    {
        $this->passed->add(Made::anime($id));
    }

    #[When('the owner passes on the anime :id')]
    public function theOwnerPassesOn(string $id): void
    {
        $this->lastResult->value = $this->pipelines->run(PassAnime::class, new ChosenAnime($id));
    }

    #[When('the owner brings back the anime :id')]
    public function theOwnerBringsBack(string $id): void
    {
        $this->lastResult->value = $this->pipelines->run(BringBackAnime::class, new ChosenAnime($id));
    }

    #[Then('it is refused as no anime')]
    public function itIsRefused(): void
    {
        Assert::isInstanceOf($this->lastResult->value, InvalidAnimeId::class);
    }
}
