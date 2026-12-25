<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\AnimeDeck;
use App\Domain\AnimeDecks;
use App\Domain\AnimeId;
use App\Domain\NewDeck;
use App\Domain\NoSuchDeck;
use PDO;
use PDOException;
use Psr\Clock\ClockInterface;
use RuntimeException;
use Safe\DateTimeImmutable;

/** The decks, in the tables `anime_deck` and `anime_deck_card`. */
final readonly class PostgresAnimeDecks implements AnimeDecks
{
    private const string DECKS = "SELECT deck.id, deck.name, deck.source,"
        . " to_char(deck.made_at AT TIME ZONE 'UTC', 'YYYY-MM-DD\"T\"HH24:MI:SS.US\"Z\"') AS made_at,"
        . " string_agg(card.mal_id::text, ',' ORDER BY card.position) AS anime,"
        . " string_agg(card.mal_id::text, ',' ORDER BY card.position) FILTER (WHERE NOT card.decided) AS undecided"
        . ' FROM anime_deck deck JOIN anime_deck_card card ON card.deck_id = deck.id';

    public function __construct(private PDO $pdo, private ClockInterface $clock)
    {
    }

    public function open(): array
    {
        return $this->decks(
            self::DECKS . ' GROUP BY deck.id HAVING NOT bool_and(card.decided) ORDER BY deck.made_at DESC, deck.id',
        );
    }

    public function find(string $id): AnimeDeck|NoSuchDeck
    {
        // compared as text: anything else than a UUID is simply not found
        return $this->decks(self::DECKS . ' WHERE deck.id::text = :id GROUP BY deck.id', ['id' => $id])[0]
            ?? new NoSuchDeck();
    }

    public function add(NewDeck $deck): AnimeDeck
    {
        $anime = implode(',', array_map(static fn (AnimeId $one): string => $one->asString(), $deck->anime));
        // one statement, so that there is never a deck without its cards
        $made = $this->run(
            'WITH deck AS ('
            . 'INSERT INTO anime_deck (name, source, made_at) VALUES (:name, :source, CAST(:now AS timestamptz))'
            . ' RETURNING id), cards AS ('
            . 'INSERT INTO anime_deck_card (deck_id, mal_id, position) SELECT deck.id, card.mal_id, card.position'
            . " FROM deck, unnest(string_to_array(:anime, ',')::integer[]) WITH ORDINALITY AS card (mal_id, position))"
            . ' SELECT id FROM deck',
            [
                'name' => $deck->name,
                'source' => $deck->source,
                'now' => $this->clock->now()->format('Y-m-d H:i:s.uP'),
                'anime' => $anime,
            ],
        );
        $found = $this->find(self::text($made[0] ?? [], 'id'));

        return $found instanceof AnimeDeck ? $found : throw new RuntimeException('The deck was not kept');
    }

    public function remove(AnimeDeck $deck): void
    {
        $this->run('DELETE FROM anime_deck WHERE id::text = :id', ['id' => $deck->id]);
    }

    public function decided(AnimeId $anime): void
    {
        $this->run('UPDATE anime_deck_card SET decided = TRUE WHERE mal_id = :anime', ['anime' => $anime->asString()]);
    }

    public function undecided(AnimeId $anime): void
    {
        $this->run('UPDATE anime_deck_card SET decided = FALSE WHERE mal_id = :anime', ['anime' => $anime->asString()]);
    }

    /**
     * @param array<string, string|null> $values
     * @return list<AnimeDeck>
     */
    private function decks(string $sql, array $values = []): array
    {
        return array_map(static fn (array $row): AnimeDeck => new AnimeDeck(
            self::text($row, 'id'),
            self::text($row, 'name'),
            is_string($row['source'] ?? null) ? $row['source'] : null,
            new DateTimeImmutable(self::text($row, 'made_at')),
            self::anime($row['anime'] ?? null),
            self::anime($row['undecided'] ?? null),
        ), $this->run($sql, $values));
    }

    /**
     * @param array<string, string|null> $values
     * @return list<array<array-key, mixed>>
     */
    private function run(string $sql, array $values): array
    {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($values);

            return array_values(array_filter($statement->fetchAll(PDO::FETCH_ASSOC), is_array(...)));
        } catch (PDOException $exception) {
            throw new RuntimeException("The decks were not reached: {$exception->getMessage()}", 0, $exception);
        }
    }

    /** @return list<AnimeId> */
    private static function anime(mixed $numbers): array
    {
        $anime = [];
        // null: a deck with nothing left to decide
        foreach (is_string($numbers) ? explode(',', $numbers) : [] as $number) {
            $one = AnimeId::from($number);
            $anime[] = $one instanceof AnimeId ? $one : throw new RuntimeException('A stored anime has no number');
        }

        return $anime;
    }

    /** @param array<array-key, mixed> $row */
    private static function text(array $row, string $column): string
    {
        return is_string($row[$column] ?? null) ? $row[$column] : throw new RuntimeException("A deck has no $column");
    }
}
