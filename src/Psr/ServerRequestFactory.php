<?php

declare(strict_types=1);

namespace BitsHost\UpmvcPsr;

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * PSR-7 / PSR-17 helper factory built on nyholm/psr7.
 */
final class ServerRequestFactory
{
    public static function factory(): Psr17Factory
    {
        return new Psr17Factory();
    }

    public static function fromGlobals(): ServerRequestInterface
    {
        $psr17   = new Psr17Factory();
        $creator = new ServerRequestCreator($psr17, $psr17, $psr17, $psr17);

        return $creator->fromGlobals();
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function jsonResponse(array $data, int $status = 200): ResponseInterface
    {
        $psr17 = new Psr17Factory();
        $body  = (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return $psr17->createResponse($status)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withBody($psr17->createStream($body));
    }

    public static function textResponse(string $text, int $status = 200): ResponseInterface
    {
        $psr17 = new Psr17Factory();

        return $psr17->createResponse($status)
            ->withHeader('Content-Type', 'text/plain; charset=utf-8')
            ->withBody($psr17->createStream($text));
    }
}
