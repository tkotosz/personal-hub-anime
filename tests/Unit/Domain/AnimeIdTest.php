<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\AnimeId;
use App\Domain\InvalidAnimeId;
use App\Tests\Support\Made;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AnimeIdTest extends TestCase
{
    public function testAPositiveNumberIsOne(): void
    {
        self::assertSame('999999999', Made::anime('999999999')->asString());
        self::assertSame('7', Made::anime('007')->asString());
        self::assertTrue(Made::anime('7')->equals(Made::anime('007')));
        self::assertFalse(Made::anime('7')->equals(Made::anime('8')));
    }

    /** @return iterable<string, array{string}> */
    public static function others(): iterable
    {
        yield 'nothing' => [''];
        yield 'zero' => ['0'];
        yield 'negative' => ['-1'];
        yield 'too long' => ['1000000000'];
        yield 'a path' => ['1/my_list_status'];
        yield 'a space' => ['1 '];
    }

    #[DataProvider('others')]
    public function testAnythingElseIsNot(string $text): void
    {
        self::assertInstanceOf(InvalidAnimeId::class, AnimeId::from($text));
    }
}
