<?php

declare(strict_types=1);

namespace App\Presentation\Http\Operations;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Http\Respond;
use Turnout\Http\Routing\Matched;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/** GET /metrics (personal-hub contract): Prometheus text. The service keeps nothing to count: only that it runs. */
final readonly class MetricsEndpoint
{
    public function __construct(private Respond $respond)
    {
    }

    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Metrics endpoint')
            ->pipe(Route::get('/metrics'))
            ->pipe(fn (Matched $matched): ResponseInterface => $this->respond
                ->text(200, "# HELP anime_up The service answers.\n# TYPE anime_up gauge\nanime_up 1\n")
                ->withHeader('content-type', 'text/plain; version=0.0.4; charset=utf-8'));
    }
}
