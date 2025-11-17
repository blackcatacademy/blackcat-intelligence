<?php

declare(strict_types=1);

namespace BlackCat\Intelligence\Runtime;

use BlackCat\Intelligence\Config\IntelligenceConfig;
use BlackCat\Intelligence\Telemetry\IntelligenceTelemetry;

final class WorkflowPlanner
{
    public function __construct(private readonly IntelligenceConfig $config, private readonly IntelligenceTelemetry $telemetry)
    {
    }

    /**
     * @param array<string,mixed> $insights
     */
    public function plan(string $reason, array $insights): string
    {
        $dir = $this->config->orchestratorManifestDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $manifest = [
            'workflow' => $this->config->orchestratorWorkflow(),
            'reason' => $reason,
            'generated_at' => gmdate('c'),
            'auth' => [
                'issuer' => $this->config->authIssuer(),
                'audience' => $this->config->authAudience(),
                'token' => $this->config->authToken(),
            ],
            'messaging' => [
                'topic' => $this->config->messagingTopic(),
            ],
            'security' => $this->config->securityPolicies(),
            'insights' => $insights,
        ];

        $base = rtrim($dir, DIRECTORY_SEPARATOR . '/');
        $file = $base . DIRECTORY_SEPARATOR . 'intelligence-' . date('Ymd-His') . '.json';
        file_put_contents($file, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->telemetry->record('workflow.planned', [
            'workflow' => $manifest['workflow'],
            'reason' => $reason,
            'manifest' => $file,
        ]);

        return $file;
    }
}
