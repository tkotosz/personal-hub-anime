<?php

declare(strict_types=1);

namespace App\Application\MakeDeck\Component;

use App\Application\MakeDeck\Data\SortedList;
use App\Domain\AccountNotReady;
use App\Domain\AnimeCatalog;
use App\Domain\ListUnavailable;
use App\Domain\NewDeck;
use App\Domain\PassedAnime;

/** What the owner decided before is told apart: a deck asks about each anime once. */
final readonly class SortList
{
    public function __construct(private AnimeCatalog $catalog, private PassedAnime $passed)
    {
    }

    public function __invoke(NewDeck $wanted): SortedList|AccountNotReady|ListUnavailable
    {
        $known = $this->catalog->numbered($wanted->anime);
        if (!is_array($known)) {
            return $known;
        }
        $passedBefore = [];
        foreach ($this->passed->all() as $anime) {
            $passedBefore[$anime->asString()] = true;
        }
        $unknown = [];
        foreach ($wanted->anime as $anime) {
            $unknown[$anime->asString()] = $anime;
        }
        $toDecide = $listed = $passed = [];
        foreach ($known as $one) {
            $id = $one->id->asString();
            unset($unknown[$id]);
            if ($one->isListed) {
                $listed[] = $one;
            } elseif (isset($passedBefore[$id])) {
                $passed[] = $one;
            } else {
                $toDecide[] = $one;
            }
        }

        return new SortedList($wanted, $toDecide, $listed, $passed, array_values($unknown));
    }
}
