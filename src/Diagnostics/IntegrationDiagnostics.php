<?php

declare(strict_types=1);

namespace BlackCat\Intelligence\Diagnostics;

use BlackCat\Intelligence\Config\IntelligenceConfig;

final class IntegrationDiagnostics
{
    public function __construct(private readonly IntelligenceConfig $config)
    {
    }

    /**
     * @return array<string,mixed>
     */
    public function run(): array
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'auth' => $this->checkAuth(),
            'crypto' => $this->checkCrypto(),
            'storage' => $this->checkStorage(),
            'telemetry' => $this->checkTelemetry(),
            'security' => $this->checkSecurity(),
        ];

        $overall = 'pass';
        foreach ($checks as $result) {
            if (($result['status'] ?? 'pass') !== 'pass') {
                $overall = 'fail';
                break;
            }
        }

        return [
            'overall' => $overall,
            'checks' => $checks,
        ];
    }

    /**
     * @return array<string,string>
     */
    private function checkDatabase(): array
    {
        $dsn = $this->config->databaseDsn();
        if ($dsn === '' || !str_contains($dsn, '://')) {
            return [
                'status' => 'fail',
                'details' => 'Missing or invalid database DSN. Expected DSN referencing blackcat-database.',
            ];
        }

        $schema = $this->config->databaseSchema();
        $parts = parse_url($dsn) ?: [];
        $details = sprintf('Database host: %s, schema: %s', $parts['host'] ?? 'unknown', $schema);

        return [
            'status' => 'pass',
            'details' => $details,
        ];
    }

    /**
     * @return array<string,string>
     */
    private function checkAuth(): array
    {
        $issuer = $this->config->authIssuer();
        $token = $this->config->authToken();
        if ($issuer === '' || strlen($token) < 16) {
            return [
                'status' => 'fail',
                'details' => 'Auth issuer/token missing – integrate with blackcat-auth.',
            ];
        }

        return [
            'status' => 'pass',
            'details' => sprintf('Issuer %s with %d byte token ready.', $issuer, strlen($token)),
        ];
    }

    /**
     * @return array<string,string>
     */
    private function checkCrypto(): array
    {
        $key = $this->config->cryptoSigningKey();
        if (strlen($key) < 16) {
            return [
                'status' => 'fail',
                'details' => 'Crypto signing key is too short – wire to blackcat-crypto.',
            ];
        }

        return [
            'status' => 'pass',
            'details' => 'Signing key length OK.',
        ];
    }

    /**
     * @return array<string,string>
     */
    private function checkStorage(): array
    {
        $storageDir = $this->config->storageDir();
        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0775, true);
        }

        if (!is_writable($storageDir)) {
            return [
                'status' => 'fail',
                'details' => 'Storage directory is not writable.',
            ];
        }

        return [
            'status' => 'pass',
            'details' => 'Storage directory ready for signal captures.',
        ];
    }

    /**
     * @return array<string,string>
     */
    private function checkTelemetry(): array
    {
        $logFile = $this->config->telemetryLogFile();
        $dir = dirname($logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        if (!is_writable($dir)) {
            return [
                'status' => 'fail',
                'details' => 'Telemetry directory not writable.',
            ];
        }

        if (is_file($logFile) && !is_writable($logFile)) {
            return [
                'status' => 'fail',
                'details' => 'Telemetry log file is not writable.',
            ];
        }

        return [
            'status' => 'pass',
            'details' => 'Telemetry sink ready.',
        ];
    }

    /**
     * @return array<string,string>
     */
    private function checkSecurity(): array
    {
        $security = $this->config->securityPolicies();
        $trusted = $security['trusted_integrations'] ?? [];
        $controls = $security['required_controls'] ?? [];
        if ($trusted === [] || $controls === []) {
            return [
                'status' => 'fail',
                'details' => 'Security policies incomplete (trusted integrations + controls required).',
            ];
        }

        return [
            'status' => 'pass',
            'details' => sprintf('Trusted: %s | Controls: %s', implode(',', $trusted), implode(',', array_keys($controls))),
        ];
    }
}
