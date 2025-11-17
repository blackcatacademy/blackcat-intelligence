<?php

declare(strict_types=1);

namespace BlackCat\Intelligence\Runtime;

use BlackCat\Intelligence\Config\IntelligenceConfig;
use BlackCat\Intelligence\Telemetry\IntelligenceTelemetry;
use InvalidArgumentException;

final class SignalIngestor
{
    public function __construct(private readonly IntelligenceConfig $config, private readonly IntelligenceTelemetry $telemetry)
    {
    }

    /**
     * @return array<string,mixed>
     */
    public function ingest(string $path): array
    {
        $signals = $this->loadSignals($path);
        if ($signals === []) {
            throw new InvalidArgumentException('No signals found in ingestion payload.');
        }

        $storageDir = $this->config->storageDir();
        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0775, true);
        }

        $base = rtrim($storageDir, DIRECTORY_SEPARATOR . '/');
        $file = $base . DIRECTORY_SEPARATOR . 'ingest-' . date('Ymd-His') . '.json';
        file_put_contents($file, json_encode($signals, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $profiles = [];
        foreach ($signals as $signal) {
            $profile = (string)($signal['profile'] ?? 'default');
            $profiles[$profile] = ($profiles[$profile] ?? 0) + 1;
        }

        $summary = [
            'stored_file' => $file,
            'signal_count' => count($signals),
            'profiles' => $profiles,
        ];

        $this->telemetry->record('signals.ingested', $summary);
        $this->telemetry->increment('intelligence_signals_total', (float)count($signals));

        return $summary;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function loadSignals(string $path): array
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException("Signal payload missing: {$path}");
        }

        $payload = (string)file_get_contents($path);
        $payload = trim($payload);
        if ($payload === '') {
            return [];
        }

        $decoded = json_decode($payload, true);
        if (is_array($decoded)) {
            return $this->normalizeSignals($decoded);
        }

        $lines = preg_split('/\r?\n/', $payload) ?: [];
        $signals = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $row = json_decode($line, true);
            if (is_array($row)) {
                $signals[] = $row;
            }
        }

        return $this->normalizeSignals($signals);
    }

    /**
     * @param array<int,mixed> $signals
     * @return array<int,array<string,mixed>>
     */
    private function normalizeSignals(array $signals): array
    {
        $normalized = [];
        foreach ($signals as $index => $signal) {
            if (!is_array($signal)) {
                continue;
            }

            $id = (string)($signal['id'] ?? sprintf('signal-%s-%d', date('His'), $index));
            $profile = (string)($signal['profile'] ?? 'default');
            $severity = (int)($signal['severity'] ?? 1);
            $severity = max(1, min(5, $severity));
            $confidence = (float)($signal['confidence'] ?? 0.5);
            $confidence = max(0.0, min(1.0, $confidence));

            $attributes = $signal['attributes'] ?? [];
            if (!is_array($attributes)) {
                $attributes = [];
            }

            $normalized[] = [
                'id' => $id,
                'profile' => $profile,
                'severity' => $severity,
                'confidence' => $confidence,
                'attributes' => $attributes,
            ];
        }

        return $normalized;
    }
}
