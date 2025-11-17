# Intelligence CLI

The Stage 1 foundation ships a batteries-included CLI for importing decisioning signals, producing insights, and wiring manifests for `blackcat-orchestrator`.

## Quick start

```bash
export BLACKCAT_DATABASE_DSN='pgsql://localhost/blackcat_intelligence'
export BLACKCAT_INTELLIGENCE_SIGNING_KEY='demo-signing-key-rotate-me'
blackcat-intelligence/bin/intelligence --config=blackcat-intelligence/config/example.intelligence.php signals:ingest blackcat-intelligence/docs/examples/signals.ndjson
```

## Commands

- `signals:ingest <file>` – normalizes JSON/NDJSON signals and persists them under `storage.dir` for later review.
- `insights:score <file>` – runs the scoring engine, honors configured risk profiles, and emits telemetry.
- `workflow:plan [reason] [signals-file]` – writes an orchestrator manifest referencing `blackcat-auth`, `blackcat-crypto`, and `blackcat-database` contracts.
- `config:show` – prints the resolved configuration payload for debugging.
- `telemetry:tail [limit]` – tails the JSONL telemetry sink.
- `checks:run` – executes security/integration diagnostics (database DSN, auth token, signing key, directories).

## Telemetry

Telemetry is emitted into `var/telemetry.ndjson` and Prometheus-compatible metrics are written to `var/telemetry.prom`. Both paths are configurable under the `telemetry` node.

## Security + Integration checks

`checks:run` surfaces pre-flight checks that verify:

1. database DSN/schema is present (`blackcat-database` contract),
2. auth issuer/token reference `blackcat-auth`,
3. signing key originates from `blackcat-crypto`,
4. storage + telemetry directories are writable, and
5. Stage 1 security policies define trusted integrations + runtime controls.

Results are exported as JSON for automation pipelines and appended to telemetry.
