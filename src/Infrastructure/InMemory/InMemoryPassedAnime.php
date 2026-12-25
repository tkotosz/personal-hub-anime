<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\AnimeId;
use App\Domain\PassedAnime;

final class InMemoryPassedAnime implements PassedAnime
{
    /** @var list<AnimeId> */
    private array $passed = [];

    public function all(): array
    {
        return $this->passed;
    }

    public function add(AnimeId $anime): void
    {
        $known = array_filter($this->passed, static fn (AnimeId $one): bool => $one->equals($anime));
        if ($known === []) {
            array_unshift($this->passed, $anime);
        }
    }

    public function remove(AnimeId $anime): void
    {
        $this->passed = array_values(
            array_filter($this->passed, static fn (AnimeId $one): bool => !$one->equals($anime)),
        );
    }
}
