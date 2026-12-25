<?php

declare(strict_types=1);

namespace App\Application\ShowSeason\Component;

use App\Application\ShowSeason\Data\ChosenSeason;
use App\Domain\Season;
use Psr\Clock\ClockInterface;

final readonly class FindSeason
{
    public function __construct(private ClockInterface $clock)
    {
    }

    public function __invoke(ChosenSeason $chosen): Season
    {
        $now = Season::at($this->clock->now());

        return $chosen === ChosenSeason::Next ? $now->next() : $now;
    }
}
