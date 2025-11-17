<?php

declare(strict_types=1);

return [
    'config_profile' => [
        'file' => dirname(__DIR__) . '/../blackcat-config/config/profiles.php',
        'environment' => 'development',
    ],
    'storage' => [
        'dir' => __DIR__ . '/../var/intelligence',
    ],
    'telemetry' => [
        'log_file' => __DIR__ . '/../var/telemetry.ndjson',
        'metrics_file' => __DIR__ . '/../var/telemetry.prom',
    ],
    'database' => [
        'dsn' => '${env:BLACKCAT_DATABASE_DSN}',
        'schema' => 'intelligence_signals',
    ],
    'auth' => [
        'issuer' => 'blackcat-auth',
        'audience' => 'intelligence-api',
        'token' => sprintf('${file:%s}', __DIR__ . '/../docs/examples/mock-token.txt'),
    ],
    'crypto' => [
        'signing_key' => '${env:BLACKCAT_INTELLIGENCE_SIGNING_KEY}',
    ],
    'messaging' => [
        'topic' => 'intelligence.events',
    ],
    'orchestrator' => [
        'workflow' => 'intelligence.workflow.evaluate',
        'manifest_dir' => __DIR__ . '/../var/workflows',
    ],
    'risk_profiles' => [
        'fraud' => ['weight' => 1.2, 'threshold' => 70],
        'abuse' => ['weight' => 0.95, 'threshold' => 60],
        'governance' => ['weight' => 1.1, 'threshold' => 50],
    ],
    'security' => [
        'trusted_integrations' => [
            'blackcat-database',
            'blackcat-auth',
            'blackcat-crypto',
            'blackcat-orchestrator',
        ],
        'required_controls' => [
            'data_masking' => 'enabled',
            'token_rotation_days' => 30,
            'audit_stream' => 'blackcat-observability',
        ],
    ],
];
