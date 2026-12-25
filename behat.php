<?php

declare(strict_types=1);

use App\Tests\Application\DecksContext;
use App\Tests\Application\DeleteDeckContext;
use App\Tests\Application\FindAnimeContext;
use App\Tests\Application\ListContext;
use App\Tests\Application\MakeDeckContext;
use App\Tests\Application\PassAnimeContext;
use App\Tests\Application\PlanAnimeContext;
use App\Tests\Application\ShowDeckContext;
use App\Tests\Application\ShowListEntryContext;
use App\Tests\Application\ShowSeasonContext;
use App\Tests\TestContainer;
use Behat\Config\Config;
use Behat\Config\Profile;
use Behat\Config\Suite;

// The application tests: the scenarios of features/ (one feature per use case), in the business's
// words, run through the use cases on the application's own container with the list in memory
// (TestContainer, made anew for each scenario). Behat gives each context, and each step, the
// services they name by type (`autowire`). Every context is listed here: the shared ones first,
// then one per use case. The way in is tested with PHPUnit (tests/Ports/).
return new Config()->withProfile(
    new Profile('default')->withSuite(
        new Suite('application', [
            'services' => TestContainer::class . '::create',
            'autowire' => true,
        ])->withContexts(
            ListContext::class,
            DecksContext::class,
            PlanAnimeContext::class,
            ShowListEntryContext::class,
            ShowSeasonContext::class,
            PassAnimeContext::class,
            FindAnimeContext::class,
            MakeDeckContext::class,
            ShowDeckContext::class,
            DeleteDeckContext::class,
        ),
    ),
);
