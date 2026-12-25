<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\AnimeId;
use App\Domain\PassedAnime;
use PDO;
use PDOException;
use Psr\Clock\ClockInterface;
use RuntimeException;

/** The anime passed on, in the table `passed_anime`. */
final readonly class PostgresPassedAnime implements PassedAnime
{
    public function __construct(private PDO $pdo, private ClockInterface $clock)
    {
    }

    public function all(): array
    {
        try {
            $select = $this->pdo->prepare('SELECT mal_id FROM passed_anime ORDER BY passed_at DESC, mal_id');
            $select->execute();

            return array_map(self::anime(...), array_values($select->fetchAll(PDO::FETCH_COLUMN)));
        } catch (PDOException $exception) {
            throw self::failed('read', $exception);
        }
    }

    public function add(AnimeId $anime): void
    {
        $this->change(
            'INSERT INTO passed_anime (mal_id, passed_at) VALUES (:anime, CAST(:now AS timestamptz))'
            . ' ON CONFLICT (mal_id) DO NOTHING',
            ['anime' => $anime->asString(), 'now' => $this->clock->now()->format('Y-m-d H:i:s.uP')],
        );
    }

    public function remove(AnimeId $anime): void
    {
        $this->change('DELETE FROM passed_anime WHERE mal_id = :anime', ['anime' => $anime->asString()]);
    }

    /** @param array<string, string> $values */
    private function change(string $sql, array $values): void
    {
        try {
            $this->pdo->prepare($sql)->execute($values);
        } catch (PDOException $exception) {
            throw self::failed('changed', $exception);
        }
    }

    private static function anime(mixed $number): AnimeId
    {
        $anime = is_int($number) || is_string($number) ? AnimeId::from((string) $number) : null;

        return $anime instanceof AnimeId ? $anime : throw new RuntimeException('A stored anime has no number');
    }

    private static function failed(string $what, PDOException $exception): RuntimeException
    {
        return new RuntimeException("The anime passed on were not $what: {$exception->getMessage()}", 0, $exception);
    }
}
