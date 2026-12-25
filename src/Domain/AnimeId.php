<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;

/** Which anime: MyAnimeList's number for it, as in the address of its page. */
final readonly class AnimeId
{
    #[NoThrow]
    private function __construct(private int $number)
    {
    }

    #[NoThrow]
    public static function from(string $text): self|InvalidAnimeId
    {
        // at most nine digits: always an int, and MyAnimeList has some 60,000 anime
        return strlen($text) <= 9 && ctype_digit($text) && (int) $text > 0
            ? new self((int) $text)
            : new InvalidAnimeId();
    }

    #[NoThrow]
    public function asString(): string
    {
        return (string) $this->number;
    }

    #[NoThrow]
    public function equals(self $other): bool
    {
        return $this->number === $other->number;
    }
}
