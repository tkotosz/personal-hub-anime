<?php

declare(strict_types=1);

namespace App\Presentation\Http\Operations;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use stdClass;
use Turnout\Http\Respond;
use Turnout\Http\Routing\Matched;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * GET /health (personal-hub contract): 200 `{"status": "ok", "checks": {}}`. The service keeps nothing, so
 * there is nothing of its own to check; MyAnimeList being away does not make it unhealthy.
 */
final readonly class HealthEndpoint
{
    public function __construct(private Respond $respond)
    {
    }

    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Health endpoint')
            ->pipe(Route::get('/health'))
            ->pipe(fn (Matched $matched): ResponseInterface => $this->respond->json(200, [
                'status' => 'ok',
                'checks' => new stdClass(),
            ]));
    }
}
