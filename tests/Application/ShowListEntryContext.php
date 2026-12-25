<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ChosenAnime;
use App\Application\ShowListEntry\Data\Found;
use App\Application\ShowListEntry\ShowListEntry;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the ShowListEntry use case (features/show_list_entry.feature). */
final class ShowListEntryContext implements Context
{
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('the owner looks up the anime :id')]
    public function theOwnerLooksUp(string $id): void
    {
        $this->lastResult->value = $this->pipelines->run(ShowListEntry::class, new ChosenAnime($id));
    }

    #[Then('the answer is :status')]
    public function theAnswerIs(string $status): void
    {
        Assert::isInstanceOf($this->lastResult->value, Found::class);
        Assert::same($this->lastResult->value->entry?->status->value, $status);
    }

    #[Then('the answer is that it is not on the list')]
    public function theAnswerIsThatItIsNotOnTheList(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Found::class);
        Assert::null($this->lastResult->value->entry);
    }
}
