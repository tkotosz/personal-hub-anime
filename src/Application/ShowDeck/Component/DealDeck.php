<?php

declare(strict_types=1);

namespace App\Application\ShowDeck\Component;

use App\Application\ShowDeck\Data\DealtDeck;
use App\Domain\AccountNotReady;
use App\Domain\AnimeCatalog;
use App\Domain\AnimeDeck;
use App\Domain\AnimeId;
use App\Domain\ListUnavailable;
use App\Domain\PassedAnime;

/** The deck's anime as MyAnimeList knows them now: one put on the list elsewhere since is no longer asked about. */
final readonly class DealDeck
{
    public function __construct(private AnimeCatalog $catalog, private PassedAnime $passed)
    {
    }

    public function __invoke(AnimeDeck $deck): DealtDeck|AccountNotReady|ListUnavailable
    {
        $mine = self::byNumber($deck->anime);
        $passed = array_filter(
            $this->passed->all(),
            static fn (AnimeId $anime): bool => isset($mine[$anime->asString()]),
        );
        $undecided = array_diff_key(self::byNumber($deck->undecided), self::byNumber($passed));
        $known = $this->catalog->numbered([...array_values($undecided), ...array_values($passed)]);
        if (!is_array($known)) {
            return $known;
        }
        $toDecide = $passedOn = [];
        foreach ($known as $one) {
            if (!isset($undecided[$one->id->asString()])) {
                $passedOn[] = $one;
            } elseif (!$one->isListed) {
                $toDecide[] = $one;
            }
        }

        return new DealtDeck($deck, $toDecide, $passedOn);
    }

    /**
     * @param array<AnimeId> $anime
     * @return array<AnimeId>
     */
    private static function byNumber(array $anime): array
    {
        $byNumber = [];
        foreach ($anime as $one) {
            $byNumber[$one->asString()] = $one;
        }

        return $byNumber;
    }
}
