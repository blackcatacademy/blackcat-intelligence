# blackcat-intelligence

Advanced decisioning engine that blends analytics + AI scoring to power governance/commerce automation.

## Stage 1 – Foundation

Stage 1 is now complete. The repo ships:

- **Config loader** – `BlackCat\\Intelligence\\Config\\IntelligenceConfig` resolves `${env:VAR}`/`${file:/path}` tokens and can optionally hydrate profile envs from `blackcat-config`.
- **CLI** – `bin/intelligence` ingests signals, scores insights, emits workflow manifests, tails telemetry, and runs diagnostics.
- **Telemetry + metrics** – JSONL telemetry sink plus Prometheus-style counters/gauges stored under `var/`.
- **Security/integration checks** – `checks:run` validates DSN/auth/crypto/storage policies and enforces trusted-integration controls.
- **Docs & tests** – `docs/CLI.md` covers usage; `tests/SmokeTest.php` validates ingestion, scoring, workflow planning, and diagnostics.

## Quick start

```bash
export BLACKCAT_DATABASE_DSN='pgsql://localhost/blackcat_intel'
export BLACKCAT_INTELLIGENCE_SIGNING_KEY='demo-signing-key-change-me'
php blackcat-intelligence/bin/intelligence --config=blackcat-intelligence/config/example.intelligence.php signals:ingest blackcat-intelligence/docs/examples/signals.ndjson
php blackcat-intelligence/bin/intelligence --config=blackcat-intelligence/config/example.intelligence.php insights:score blackcat-intelligence/docs/examples/signals.ndjson
php blackcat-intelligence/bin/intelligence --config=blackcat-intelligence/config/example.intelligence.php checks:run
```

Telemetry lands in `var/telemetry.ndjson`, manifests under `var/workflows/`, and sanitized signals under `var/intelligence/`.
