<?php

declare(strict_types=1);

namespace BitsHost\UpmvcPsr\Tests\Unit;

use BitsHost\UpmvcPsr\Psr15Pipeline;
use BitsHost\UpmvcPsr\PsrBridgeServiceProvider;
use BitsHost\UpmvcPsr\PsrMiddlewareAdapter;
use BitsHost\UpmvcPsr\ServerRequestFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class PsrBridgeTest extends TestCase
{
    public function testJsonAndTextResponsesAreValidPsr7(): void
    {
        $json = ServerRequestFactory::jsonResponse(['ok' => true, 'v' => 2], 201);
        $this->assertSame(201, $json->getStatusCode());
        $this->assertSame('application/json; charset=utf-8', $json->getHeaderLine('Content-Type'));
        $this->assertSame('{"ok":true,"v":2}', (string) $json->getBody());

        $text = ServerRequestFactory::textResponse('pong', 200);
        $this->assertSame(200, $text->getStatusCode());
        $this->assertSame('pong', (string) $text->getBody());
    }

    public function testPsr15PipelineRunsInFifoOrderAndEnrichesRequestAndResponse(): void
    {
        $order = [];

        $mw1 = new class ($order) implements MiddlewareInterface {
            /** @param list<string> $order */
            public function __construct(private array &$order)
            {
            }

            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                $this->order[] = 'mw1:before';
                $res = $handler->handle($request->withAttribute('trace_id', 'tr_123'));
                $this->order[] = 'mw1:after';
                return $res->withHeader('X-Trace', 'tr_123');
            }
        };

        $mw2 = new class ($order) implements MiddlewareInterface {
            /** @param list<string> $order */
            public function __construct(private array &$order)
            {
            }

            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                $this->order[] = 'mw2:before';
                $res = $handler->handle($request->withAttribute('role', 'admin'));
                $this->order[] = 'mw2:after';
                return $res->withHeader('X-Role', 'admin');
            }
        };

        $req = ServerRequestFactory::factory()->createServerRequest('GET', 'https://example.test/api/ping');
        $pipeline = (new Psr15Pipeline())->withMiddleware($mw1, $mw2);

        $response = $pipeline->handle($req, function (ServerRequestInterface $r) use (&$order): ResponseInterface {
            $order[] = 'handler';
            return ServerRequestFactory::jsonResponse([
                'trace' => $r->getAttribute('trace_id'),
                'role'  => $r->getAttribute('role'),
            ]);
        });

        $this->assertSame(['mw1:before', 'mw2:before', 'handler', 'mw2:after', 'mw1:after'], $order);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('tr_123', $response->getHeaderLine('X-Trace'));
        $this->assertSame('admin', $response->getHeaderLine('X-Role'));
        $this->assertSame('{"trace":"tr_123","role":"admin"}', (string) $response->getBody());
    }

    public function testPsr15PipelineShortCircuitsWithoutCallingFinalHandler(): void
    {
        $authGuard = new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return ServerRequestFactory::jsonResponse(['error' => 'Unauthorized'], 401);
            }
        };

        $called = false;
        $req = ServerRequestFactory::factory()->createServerRequest('GET', 'https://example.test/secret');
        $res = (new Psr15Pipeline($authGuard))->handle($req, function () use (&$called): ResponseInterface {
            $called = true;
            return ServerRequestFactory::textResponse('should not run');
        });

        $this->assertFalse($called);
        $this->assertSame(401, $res->getStatusCode());
    }

    public function testAdapterPassesThroughToNativeUpmvcCallable(): void
    {
        $enricher = new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request->withAttribute('oauth_user_id', 42));
            }
        };

        $req = ServerRequestFactory::factory()->createServerRequest('POST', 'https://example.test/api/orders');
        $out = PsrMiddlewareAdapter::run(
            $enricher,
            static fn(ServerRequestInterface $r): int => (int) $r->getAttribute('oauth_user_id'),
            $req,
            autoEmit: false,
        );

        $this->assertFalse($out['short_circuited']);
        $this->assertSame(42, $out['result']);
    }

    public function testAdapterInterceptsShortCircuitResponse(): void
    {
        $blocker = new class implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return ServerRequestFactory::jsonResponse(['error' => 'Too Many Requests'], 429);
            }
        };

        $called = false;
        $req = ServerRequestFactory::factory()->createServerRequest('GET', 'https://example.test/api/orders');
        $out = PsrMiddlewareAdapter::run(
            $blocker,
            static function () use (&$called): string {
                $called = true;
                return 'never';
            },
            $req,
            autoEmit: false,
        );

        $this->assertFalse($called);
        $this->assertTrue($out['short_circuited']);
        $this->assertNotNull($out['response']);
        $this->assertSame(429, $out['response']->getStatusCode());
    }

    public function testServiceProviderExists(): void
    {
        $this->assertTrue(class_exists(PsrBridgeServiceProvider::class));
    }
}
