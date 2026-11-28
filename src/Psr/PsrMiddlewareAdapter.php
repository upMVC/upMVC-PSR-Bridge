<?php

declare(strict_types=1);

namespace BitsHost\UpmvcPsr;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;

/**
 * Adapts external PSR-15 middleware to run cleanly around a native upMVC controller/callable.
 *
 * - If the PSR-15 middleware short-circuits (e.g. returns 401/429 without calling $next),
 *   the returned ResponseInterface is emitted (or returned when $autoEmit = false).
 * - If the PSR-15 middleware delegates to $next, the native upMVC callable receives the
 *   (possibly attribute-enriched) ServerRequestInterface and runs normally.
 */
final class PsrMiddlewareAdapter
{
    /**
     * @param callable(ServerRequestInterface): mixed $nativeNext
     * @return array{short_circuited:bool, response:?ResponseInterface, result:mixed}
     */
    public static function run(
        MiddlewareInterface $middleware,
        callable $nativeNext,
        ?ServerRequestInterface $request = null,
        bool $autoEmit = true,
    ): array {
        $req          = $request ?? ServerRequestFactory::fromGlobals();
        $reachedNext  = false;
        $nativeResult = null;
        $sentinel     = ServerRequestFactory::factory()->createResponse(200);

        $response = $middleware->process($req, new CallableRequestHandler(
            static function (ServerRequestInterface $passedReq) use ($nativeNext, &$reachedNext, &$nativeResult, $sentinel): ResponseInterface {
                $reachedNext  = true;
                $nativeResult = $nativeNext($passedReq);
                if ($nativeResult instanceof ResponseInterface) {
                    return $nativeResult;
                }
                return $sentinel;
            }
        ));

        if (!$reachedNext) {
            if ($autoEmit) {
                ResponseEmitter::emit($response);
            }
            return [
                'short_circuited' => true,
                'response'        => $response,
                'result'          => null,
            ];
        }

        if ($nativeResult instanceof ResponseInterface && $autoEmit) {
            ResponseEmitter::emit($response);
        }

        return [
            'short_circuited' => false,
            'response'        => $response !== $sentinel ? $response : null,
            'result'          => $nativeResult,
        ];
    }
}
