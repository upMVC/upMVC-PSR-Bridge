<?php

declare(strict_types=1);

namespace BitsHost\UpmvcPsr;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Lightweight FIFO PSR-15 middleware pipeline.
 */
final class Psr15Pipeline
{
    /** @var list<MiddlewareInterface> */
    private array $middlewares = [];

    public function __construct(MiddlewareInterface ...$middlewares)
    {
        $this->middlewares = array_values($middlewares);
    }

    public function withMiddleware(MiddlewareInterface ...$middlewares): self
    {
        $clone = clone $this;
        foreach ($middlewares as $mw) {
            $clone->middlewares[] = $mw;
        }
        return $clone;
    }

    /**
     * @param RequestHandlerInterface|callable(ServerRequestInterface): ResponseInterface $finalHandler
     */
    public function handle(ServerRequestInterface $request, RequestHandlerInterface|callable $finalHandler): ResponseInterface
    {
        $handler = $finalHandler instanceof RequestHandlerInterface
            ? $finalHandler
            : new CallableRequestHandler($finalHandler);

        for ($i = count($this->middlewares) - 1; $i >= 0; $i--) {
            $middleware = $this->middlewares[$i];
            $next       = $handler;
            $handler    = new CallableRequestHandler(
                static fn(ServerRequestInterface $req): ResponseInterface => $middleware->process($req, $next)
            );
        }

        return $handler->handle($request);
    }
}
