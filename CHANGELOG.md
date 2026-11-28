# Changelog

## [Unreleased]

## v0.1.0 - Initial PSR-7 / PSR-15 / PSR-17 Bridge (2026-11-28)

### Added
- `BitsHost\UpmvcPsr\ServerRequestFactory` (`fromGlobals`, `factory`, `jsonResponse`, `textResponse` via `nyholm/psr7` + `nyholm/psr7-server`).
- `BitsHost\UpmvcPsr\CallableRequestHandler` & `Psr15Pipeline` (FIFO PSR-15 middleware pipeline with short-circuit support).
- `BitsHost\UpmvcPsr\PsrMiddlewareAdapter` (run external PSR-15 middleware seamlessly around native `upMVC` controllers).
- `BitsHost\UpmvcPsr\ResponseEmitter` (clean PSR-7 SAPI emitter preserving multiple `Set-Cookie` headers).
- `BitsHost\UpmvcPsr\PsrBridgeServiceProvider`, PHPUnit test suite (`PsrBridgeTest`), PHPStan level 5, and GitHub Actions CI (`PHP 8.3/8.4`, `composer audit`).
