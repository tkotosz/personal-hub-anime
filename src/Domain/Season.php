<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use Tkotosz\NoThrow\NoThrow;

/** A season of the anime calendar: winter is January to March, fall October to December. */
final readonly class Season
{
    #[NoThrow]
    public function __construct(public int $year, public SeasonName $name)
    {
    }

    #[NoThrow]
    public static function at(DateTimeImmutable $time): self
    {
        return new self((int) $time->format('Y'), match (intdiv((int) $time->format('n') - 1, 3)) {
            0 => SeasonName::Winter,
            1 => SeasonName::Spring,
            2 => SeasonName::Summer,
            default => SeasonName::Fall,
        });
    }

    #[NoThrow]
    public function next(): self
    {
        return match ($this->name) {
            SeasonName::Winter => new self($this->year, SeasonName::Spring),
            SeasonName::Spring => new self($this->year, SeasonName::Summer),
            SeasonName::Summer => new self($this->year, SeasonName::Fall),
            SeasonName::Fall => new self($this->year + 1, SeasonName::Winter),
        };
    }

    #[NoThrow]
    public function equals(self $other): bool
    {
        return $this->year === $other->year && $this->name === $other->name;
    }
}
