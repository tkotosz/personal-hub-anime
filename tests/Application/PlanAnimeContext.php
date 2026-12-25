<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ChosenAnime;
use App\Application\PlanAnime\Data\Planned;
use App\Application\PlanAnime\PlanAnime;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the PlanAnime use case (features/plan_anime.feature). */
final class PlanAnimeContext implements Context
{
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('the owner plans the anime :id')]
    public function theOwnerPlans(string $id): void
    {
        $this->lastResult->value = $this->pipelines->run(PlanAnime::class, new ChosenAnime($id));
    }

    #[Then('it was added')]
    public function itWasAdded(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Planned::class);
        Assert::true($this->lastResult->value->added);
    }

    #[Then('it was there already')]
    public function itWasThereAlready(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Planned::class);
        Assert::false($this->lastResult->value->added);
    }
}
