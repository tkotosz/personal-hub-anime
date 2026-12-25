<?php

declare(strict_types=1);

use App\Domain\AnimeCatalog;
use App\Domain\AnimeDecks;
use App\Domain\AnimeList;
use App\Domain\PassedAnime;
use App\Domain\SeasonCalendar;
use App\Infrastructure\MyAnimeList\HttpAnimeCatalog;
use App\Infrastructure\MyAnimeList\HttpAnimeList;
use App\Infrastructure\MyAnimeList\HttpSeasonCalendar;
use App\Infrastructure\MyAnimeList\MyAnimeListApi;
use App\Infrastructure\Postgres\Connection;
use App\Infrastructure\Postgres\PostgresAnimeDecks;
use App\Infrastructure\Postgres\PostgresPassedAnime;
use App\Infrastructure\SystemClock;
use App\Presentation\Cli\Cli;
use App\Presentation\Http\Api;
use App\Presentation\Http\Middleware;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;
use OpenTelemetry\API\Globals;
use PersonalHub\Sdk\Connections\Connections;
use PersonalHub\Sdk\Correlation\CorrelationId;
use PersonalHub\Sdk\Logging\LogContext;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Tkotosz\Container\Container;
use Turnout\Application;
use Turnout\Console\Commands;
use Turnout\Environment;
use Turnout\Http\Middlewares;
use Turnout\OpenTelemetry\Spans;
use Turnout\Pipeline\Observer;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

// What autowiring can't handle: every other class is created from its constructor. The settings
// come from environment variables (README, "The image").

return [
    // the service over HTTP, the middleware every request goes through first, its console commands
    Application::class => Api::class,
    Middlewares::class => Middleware::class,
    Commands::class => Cli::class,

    // its database: the anime passed on, the decks
    PDO::class => static fn (Container $c): PDO => Connection::fromUrl(
        $c->get(Environment::class)->variable('DATABASE_URL')
            ?? throw new LogicException('DATABASE_URL is not set (README, "The image")'),
    ),
    PassedAnime::class => PostgresPassedAnime::class,
    AnimeDecks::class => PostgresAnimeDecks::class,

    // MyAnimeList: the owner's list, the seasons and all anime, with the token connections gives. HTTP clients
    // without a logger, as the tokens travel in their headers
    AnimeList::class => HttpAnimeList::class,
    SeasonCalendar::class => HttpSeasonCalendar::class,
    AnimeCatalog::class => HttpAnimeCatalog::class,
    MyAnimeListApi::class => static fn (Container $c): MyAnimeListApi => new MyAnimeListApi(
        HttpClient::create(),
        new Connections(
            HttpClient::create(),
            $c->get(Environment::class)->variable('SERVICE_TOKEN') ?? '',
            $c->get(ClockInterface::class),
            $c->get(Environment::class)->variable('CONNECTIONS_URL') ?? 'http://connections:8080',
        ),
    ),
    ClockInterface::class => SystemClock::class,

    // log lines: JSON on the error output, with service, level, correlationId and traceId
    // (personal-hub contract); LOG_LEVEL sets the lowest level written (info by default). The
    // kernel logs a step that threw with this logger (Turnout's LogFailures): its run's id
    // (`runId`, the name of the run's file in var/traces) is copied beside traceId, under "extra"
    CorrelationId::class => static fn (): CorrelationId => new CorrelationId(),
    LoggerInterface::class => static fn (Container $c): LoggerInterface => new Logger(
        'anime',
        [new StreamHandler('php://stderr', match ($c->get(Environment::class)->variable('LOG_LEVEL')) {
            'debug' => Level::Debug,
            'notice' => Level::Notice,
            'warning' => Level::Warning,
            'error' => Level::Error,
            default => Level::Info,
        })->setFormatter(new JsonFormatter())],
        [
            new LogContext($c->get(CorrelationId::class), 'anime'),
            static fn (LogRecord $record): LogRecord => is_string($record->context['runId'] ?? null)
                ? $record->with(extra: [...$record->extra, 'runId' => $record->context['runId']])
                : $record,
        ],
    ),

    // the runs where something broke (a step threw), kept to replay (README "Failed runs"):
    // without values (they may hold personal data), at most 200 a pipeline, the oldest removed
    // first, in var/traces (a volume where it runs). The tests keep none (TestContainer).
    Traces::class => static fn (): Traces => new Traces(
        dirname(__DIR__) . '/var/traces',
        Keep::Failures,
        values: false,
        most: 200,
        root: dirname(__DIR__),
    ),

    // a span for every run and each of its stages (tkotosz/turnout-opentelemetry), from the
    // tracer provider OpenTelemetry's autoloading set up (the OTEL_* settings): a run's span
    // is a child of the span current when it starts (the request's, an event's consumer span)
    Observer::class => static fn (): Observer => new Spans(Globals::tracerProvider()->getTracer('turnout')),
];
