<?php

declare(strict_types=1);

namespace BitsHost\UpmvcPsr;

use App\Etc\Application;
use App\Etc\Router;

/**
 * Optional universal upMVC pack provider for PSR-7 / PSR-15 / PSR-17 interoperability.
 * Adds zero overhead or routes unless explicitly used by host controllers/packs.
 */
final class PsrBridgeServiceProvider
{
    public function register(Application $app): void
    {
        // Pure opt-in bridge library; no forced global middleware or HTTP routes.
    }

    public function boot(Application $app, Router $router): void
    {
        // Host apps use ServerRequestFactory, Psr15Pipeline, PsrMiddlewareAdapter, ResponseEmitter.
    }
}
