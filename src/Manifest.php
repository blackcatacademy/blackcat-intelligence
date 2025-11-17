<?php

declare(strict_types=1);

namespace BlackCat\Intelligence;

/**
 * Auto-generated descriptor stub to anchor blackcat-intelligence source tree.
 * Populate orchestrators/services per docs/ROADMAP.md.
 */
final class Manifest
{
    public const REPOSITORY = 'blackcat-intelligence';

    public static function describe(): array
    {
        return [
            'repository' => self::REPOSITORY,
            'role' => 'Advanced decisioning engine.',
            'integrations' => 'Blends analytics + AI to supply recommendations/anomaly detection for governance/commerce.',
            'status' => 'stage-1-foundation',
            'capabilities' => [
                'config_loader' => '\\BlackCat\\Intelligence\\Config\\IntelligenceConfig',
                'cli' => 'bin/intelligence',
                'telemetry' => 'var/telemetry.ndjson',
                'diagnostics' => '\\BlackCat\\Intelligence\\Diagnostics\\IntegrationDiagnostics',
            ],
        ];
    }
}
