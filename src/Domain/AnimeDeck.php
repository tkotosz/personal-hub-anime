<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use Tkotosz\NoThrow\NoThrow;

/** A deck made from a list of anime. */
final readonly class AnimeDeck
{
    /**
     * @param string|null $source the address of what the list is from
     * @param list<AnimeId> $anime all it was made with, in the list's order
     * @param list<AnimeId> $undecided those of them the owner neither planned nor passed on
     */
    #[NoThrow]
    public function __construct(
        public string $id,
        public string $name,
        public ?string $source,
        public DateTimeImmutable $madeAt,
        public array $anime,
        public array $undecided,
    ) {
    }
}
