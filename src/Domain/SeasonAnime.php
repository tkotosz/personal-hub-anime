<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;

/** An anime of a season, with what the owner needs to decide about it. */
final readonly class SeasonAnime
{
    /** what MyAnimeList lists beside anime to watch: music videos, advertisements, trailers */
    private const array CLIPS = ['music', 'cm', 'pv'];

    /**
     * @param string $title the English one where there is one
     * @param string|null $startsOn as exact as it is known: `2027-01-08`, `2027-01` or `2027`
     * @param Season|null $startsIn the season it starts in; null when it is not known
     * @param int $members how many people have it on their list
     * @param bool $isListed whether it is on the owner's list, with any status
     * @param list<string> $studios
     * @param list<string> $genres
     */
    #[NoThrow]
    public function __construct(
        public AnimeId $id,
        public string $title,
        public string $originalTitle,
        public string $format,
        public ?string $startsOn,
        public ?Season $startsIn,
        public int $members,
        public bool $isListed,
        public ?int $episodes = null,
        public ?float $score = null,
        public ?string $source = null,
        public ?string $synopsis = null,
        public ?string $cover = null,
        public array $studios = [],
        public array $genres = [],
    ) {
    }

    #[NoThrow]
    public function isClip(): bool
    {
        return in_array($this->format, self::CLIPS, true);
    }

    /** A season's list also has those that go on from an earlier one. */
    #[NoThrow]
    public function goesOnFromBefore(Season $season): bool
    {
        return $this->startsIn !== null && !$this->startsIn->equals($season);
    }
}
