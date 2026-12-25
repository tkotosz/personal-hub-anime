<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\AccountNotReady;
use App\Domain\ListEntry;
use App\Domain\ListStatus;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;
use App\Infrastructure\InMemory\InMemoryAnimeList;
use App\Tests\Support\Made;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Webmozart\Assert\Assert;

/** The owner's list as it is before a use case and after it, and the problems both use cases can give. */
final class ListContext implements Context
{
    public function __construct(private readonly InMemoryAnimeList $list, private readonly LastResult $lastResult)
    {
    }

    #[Given("the anime :id is not on the owner's list")]
    public function theAnimeIsNotOnTheList(string $id): void
    {
        $this->list->know(Made::anime($id));
    }

    #[Given("the anime :id is on the owner's list as :status")]
    public function theAnimeIsOnTheListAs(string $id, string $status): void
    {
        $this->list->know(Made::anime($id), ListStatus::from($status));
    }

    #[Given("the owner's account is not connected")]
    public function theAccountIsNotConnected(): void
    {
        $this->list->problem = new AccountNotReady();
    }

    #[Given('the list does not answer')]
    public function theListDoesNotAnswer(): void
    {
        $this->list->problem = new ListUnavailable('It did not answer');
    }

    #[Then('the anime :id is on the list as :status')]
    public function theAnimeIsNowOnTheListAs(string $id, string $status): void
    {
        $entry = $this->list->entry(Made::anime($id));
        Assert::isInstanceOf($entry, ListEntry::class);
        Assert::same($entry->status->value, $status);
    }

    #[Then('there is no such anime')]
    public function thereIsNoSuchAnime(): void
    {
        Assert::isInstanceOf($this->lastResult->value, NoSuchAnime::class);
    }

    #[Then('the owner has to connect the account')]
    public function theOwnerHasToConnect(): void
    {
        Assert::isInstanceOf($this->lastResult->value, AccountNotReady::class);
    }

    #[Then('the owner has to try again later')]
    public function theOwnerHasToTryAgain(): void
    {
        Assert::isInstanceOf($this->lastResult->value, ListUnavailable::class);
    }
}
