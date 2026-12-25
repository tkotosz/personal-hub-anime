<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use BackedEnum;
use DateTimeImmutable as NativeDateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use JsonException;
use PDO;
use PDOException;
use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;
use Psr\Clock\ClockInterface;
use RuntimeException;
use Safe\DateTimeImmutable;
use Safe\Exceptions\UrlException;
use Turnout\Pipeline\DomainError;
use UnitEnum;

/**
 * The layers keep to themselves, checked by PHPStan (phpat; registered in phpstan.dist.neon).
 * The domain, the application and the adapters may use only what is listed for them: a package
 * or a class of PHP's that isn't listed fails, on purpose (add it here when a layer needs it).
 */
final class Layers
{
    public function testTheDomainUsesOnlyItself(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Domain'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\Domain'),
                Selector::inNamespace('Tkotosz\NoThrow'),
                Selector::classname(BackedEnum::class),
                Selector::classname(NativeDateTimeImmutable::class),
                // a value that can't be made (InvalidAnimeId) is a domain error, as the pipeline knows them
                Selector::classname(DomainError::class),
            )
            ->because('the domain is what the other layers build on');
    }

    public function testTheApplicationUsesOnlyTheDomainAndThePipeline(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Application'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\Domain'),
                Selector::inNamespace('App\Application'),
                Selector::inNamespace('Turnout\Pipeline'),
                // a command that is one of a few choices
                Selector::classname(UnitEnum::class),
                // the time, from the clock the container gives
                Selector::classname(ClockInterface::class),
                Selector::inNamespace('Tkotosz\NoThrow'),
            )
            ->because('a use case takes a command and gives a domain result; it knows no way in, no adapter');
    }

    public function testTheAdaptersUseOnlyTheDomain(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Infrastructure'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\Domain'),
                Selector::inNamespace('App\Infrastructure'),
                // the database
                Selector::classname(PDO::class),
                Selector::classname(PDOException::class),
                Selector::classname(RuntimeException::class),
                Selector::classname(InvalidArgumentException::class),
                Selector::classname(UrlException::class),
                // the clock connections' tokens are kept by
                Selector::classname(ClockInterface::class),
                Selector::classname(DateTimeZone::class),
                // MyAnimeList is asked with them
                Selector::inNamespace('Symfony\Contracts\HttpClient'),
                Selector::inNamespace('PersonalHub\Sdk\Connections'),
                Selector::classname(JsonException::class),
                Selector::classname(NativeDateTimeImmutable::class),
                Selector::classname(DateTimeImmutable::class),
            )
            ->because('an adapter implements a domain interface; the container picks it');
    }

    public function testTheHttpWayInKnowsNothingOfTheOthers(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Presentation\Http'))
            ->shouldNot()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Symfony\Component\Console'),
                Selector::inNamespace('Turnout\Console'),
                Selector::inNamespace('App\Presentation\Cli'),
            )
            ->because('each way in stands on its own');
    }

    public function testTheConsoleWayInKnowsNothingOfHttp(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Presentation\Cli'))
            ->shouldNot()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Psr\Http'),
                Selector::inNamespace('Turnout\Http'),
                Selector::inNamespace('App\Presentation\Http'),
            )
            ->because('each way in stands on its own');
    }
}
