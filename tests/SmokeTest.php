<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use BlackCat\Intelligence\Config\IntelligenceConfig;
use BlackCat\Intelligence\Diagnostics\IntegrationDiagnostics;
use BlackCat\Intelligence\Runtime\InsightEngine;
use BlackCat\Intelligence\Runtime\SignalIngestor;
use BlackCat\Intelligence\Runtime\WorkflowPlanner;
use BlackCat\Intelligence\Telemetry\IntelligenceTelemetry;
use RuntimeException;

putenv('BLACKCAT_DATABASE_DSN=pgsql://localhost/blackcat_intelligence');
putenv('BLACKCAT_INTELLIGENCE_SIGNING_KEY=demo-signing-key-stage-one');

$configPath = __DIR__ . '/../config/example.intelligence.php';
$config = IntelligenceConfig::fromFile($configPath);
$telemetry = IntelligenceTelemetry::fromConfig($config);
$ingestor = new SignalIngestor($config, $telemetry);
$engine = new InsightEngine($config, $telemetry);
$diagnostics = new IntegrationDiagnostics($config);
$planner = new WorkflowPlanner($config, $telemetry);

$summary = $ingestor->ingest(__DIR__ . '/../docs/examples/signals.ndjson');
if (($summary['signal_count'] ?? 0) < 1) {
    throw new RuntimeException('Smoke test failed: expected ingested signals.');
}

$signals = $ingestor->loadSignals($summary['stored_file']);
$scores = $engine->scoreSignals($signals);
if (($scores['signals_evaluated'] ?? 0) !== ($summary['signal_count'] ?? 0)) {
    throw new RuntimeException('Smoke test failed: scoring mismatch.');
}

$manifest = $planner->plan('smoke-test', $scores);
if (!is_file($manifest)) {
    throw new RuntimeException('Smoke test failed: workflow manifest missing.');
}

$checks = $diagnostics->run();
if (($checks['overall'] ?? 'fail') !== 'pass') {
    throw new RuntimeException('Smoke test failed: diagnostics did not pass.');
}

$tail = $telemetry->tail(5);
if ($tail === []) {
    throw new RuntimeException('Smoke test failed: telemetry not written.');
}

echo "blackcat-intelligence smoke test ok\n";
