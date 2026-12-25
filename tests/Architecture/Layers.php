<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use BackedEnum;
use DateTimeImmutable as NativeDateTimeImmutable;
use DateTimeZone;
use JsonException;
use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;
use Psr\Clock\ClockInterface;
use Safe\DateTimeImmutable;
use Turnout\Pipeline\DomainError;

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
}
