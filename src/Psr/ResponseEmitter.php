<?php

declare(strict_types=1);

namespace BitsHost\UpmvcPsr;

use Psr\Http\Message\ResponseInterface;

/**
 * Emits a PSR-7 ResponseInterface cleanly to PHP SAPI output.
 */
final class ResponseEmitter
{
    public static function emit(ResponseInterface $response): void
    {
        if (!headers_sent()) {
            $statusLine = sprintf(
                'HTTP/%s %d%s',
                $response->getProtocolVersion(),
                $response->getStatusCode(),
                $response->getReasonPhrase() !== '' ? ' ' . $response->getReasonPhrase() : ''
            );
            header($statusLine, true, $response->getStatusCode());

            foreach ($response->getHeaders() as $name => $values) {
                $replace = strtolower($name) !== 'set-cookie';
                foreach ($values as $value) {
                    header(sprintf('%s: %s', $name, $value), $replace);
                    $replace = false;
                }
            }
        }

        $body = $response->getBody();
        if ($body->isSeekable()) {
            $body->rewind();
        }
        while (!$body->eof()) {
            echo $body->read(8192);
        }
    }
}
