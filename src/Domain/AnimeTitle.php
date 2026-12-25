<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;

/** A title to search for, as somebody wrote or said it. */
final readonly class AnimeTitle
{
    #[NoThrow]
    private function __construct(private string $text)
    {
    }

    #[NoThrow]
    public static function from(string $text): self|InvalidTitles
    {
        $text = trim($text);

        return $text === '' ? new InvalidTitles('A title has to say something.') : new self($text);
    }

    #[NoThrow]
    public function asString(): string
    {
        return $this->text;
    }
}
