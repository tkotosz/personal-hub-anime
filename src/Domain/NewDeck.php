<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;

/** A deck to be made: named, with the address of what its anime are from, each anime once. */
final readonly class NewDeck
{
    public const int MOST_ANIME = 50;
    private const int LONGEST_NAME = 100;
    private const int LONGEST_SOURCE = 500;

    /** @param list<AnimeId> $anime */
    #[NoThrow]
    private function __construct(public string $name, public ?string $source, public array $anime)
    {
    }

    /** @param list<string> $malIds */
    #[NoThrow]
    public static function from(string $name, ?string $source, array $malIds): self|InvalidDeck
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > self::LONGEST_NAME) {
            return new InvalidDeck('name', 'A deck has a name of at most ' . self::LONGEST_NAME . ' characters.');
        }
        // it becomes a link on the owner's page
        if ($source !== null && !self::isWebAddress($source)) {
            return new InvalidDeck('source', 'The source is a web address (https://…).');
        }
        $anime = [];
        foreach ($malIds as $malId) {
            $one = AnimeId::from($malId);
            if ($one instanceof InvalidAnimeId) {
                return new InvalidDeck('malIds', "\"$malId\" is no number of an anime at MyAnimeList.");
            }
            $anime[$one->asString()] = $one;
        }
        if ($anime === [] || count($anime) > self::MOST_ANIME) {
            return new InvalidDeck('malIds', 'A deck has 1 to ' . self::MOST_ANIME . ' anime.');
        }

        return new self($name, $source, array_values($anime));
    }

    #[NoThrow]
    private static function isWebAddress(string $text): bool
    {
        return (str_starts_with($text, 'https://') || str_starts_with($text, 'http://'))
            && strlen($text) <= self::LONGEST_SOURCE
            && filter_var($text, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * The same deck with fewer anime.
     *
     * @param list<AnimeId> $anime
     */
    #[NoThrow]
    public function withOnly(array $anime): self
    {
        return new self($this->name, $this->source, $anime);
    }
}
