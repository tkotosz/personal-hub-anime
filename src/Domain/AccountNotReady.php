<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/** The owner's MyAnimeList account can't be used until they connect it (again) or grant it: asking again won't help. */
final readonly class AccountNotReady implements DomainError
{
}
