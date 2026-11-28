# AGENTS.md — `bitshost/upmvc-psr-bridge`

## Scope & KISS Guardrails
- **Opt-in universal `upMVC` pack (not SaaS-only):** keeps the `upMVC` kernel zero-dependency ("Direct PHP First") while giving apps full **PSR-7 / PSR-15 / PSR-17** interoperability whenever they need external PSR middleware or handlers.
- Built on `nyholm/psr7` + `nyholm/psr7-server` + official `psr/http-*` interfaces.
- Never force global middleware or rewrite the native `upMVC` router — always opt-in per controller/module.
