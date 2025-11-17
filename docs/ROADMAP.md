# blackcat-intelligence Roadmap

**Role**: Advanced decisioning engine.

**Key Integrations**: Blends analytics + AI to supply recommendations/anomaly detection for governance/commerce.

## Stage 1 – Foundation
- Confirm owners, objectives, and dependencies.
- Wire configuration/CLI scaffolding so blackcat-intelligence services run locally.
- Capture security/performance baselines while aligning with shared crypto/auth/database contracts.

### Stage 1 Delivery
- `BlackCat\Intelligence\Config\IntelligenceConfig` now loads configs (env/file interpolation + optional `blackcat-config` profile hydration).
- `bin/intelligence` CLI implements `signals:ingest`, `insights:score`, `workflow:plan`, `config:show`, `telemetry:tail`, and `checks:run`.
- Telemetry lands in `var/telemetry.ndjson` with Prometheus counters/gauges in `var/telemetry.prom`.
- `IntegrationDiagnostics` runs security/integration checks referencing `blackcat-database`, `blackcat-auth`, `blackcat-crypto`, and storage/telemetry dirs.
- Docs (`README.md`, `docs/CLI.md`) and tests (`tests/SmokeTest.php`) document/verify the Stage 1 baseline.

## Stage 2 – Integration
- Connect with listed integrations to exchange data/events/config.
- Expand tests (unit, contract, smoke) and document installer hooks.
- Emit telemetry/metrics compatible with blackcat-observability.

## Stage 3 – Advanced Capabilities
- Deliver differentiating features promised in Advanced decisioning engine. scope.
- Harden multi-tenant, HA, and governance controls.
- Publish guides + API surface for AI installer + marketplace discovery.

## Follow-ups
- Iterate with `ECOSYSTEM.md` updates and cross-repo RFCs.
- Track adoption metrics through blackcat-usage + payout incentives.

## Stage 4 – Cross-Ecosystem Automation
- Wire blackcat-intelligence services into installer/orchestrator pipelines for push-button deployments.
- Expand contract tests covering dependencies listed in ECOSYSTEM.md.
- Publish metrics/controls so observability, security, and governance repos can reason about blackcat-intelligence automatically.

## Stage 5 – Continuous AI Augmentation
- Ship AI-ready manifests/tutorials enabling GPT installers to compose blackcat-intelligence stacks autonomously.
- Add self-healing + policy feedback loops leveraging blackcat-agent, blackcat-governance, and marketplace signals.
- Feed anonymized adoption data to blackcat-usage and reward contributors via blackcat-payout.
