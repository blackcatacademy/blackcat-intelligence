<?php

declare(strict_types=1);

namespace BlackCat\Intelligence\Telemetry;

use BlackCat\Intelligence\Config\IntelligenceConfig;

final class IntelligenceTelemetry
{
    /** @var array<string,float> */
    private array $counters = [];
    /** @var array<string,float> */
    private array $gauges = [];

    public function __construct(private readonly string $logFile, private readonly ?string $metricsFile)
    {
    }

    public static function fromConfig(IntelligenceConfig $config): self
    {
        return new self($config->telemetryLogFile(), $config->telemetryMetricsFile());
    }

    /**
     * @param array<string,mixed> $context
     */
    public function record(string $event, array $context = []): void
    {
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $entry = [
            'timestamp' => gmdate('c'),
            'event' => $event,
            'context' => $context,
        ];
        file_put_contents($this->logFile, json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND);
    }

    public function increment(string $metric, float $value = 1.0): void
    {
        $this->counters[$metric] = ($this->counters[$metric] ?? 0.0) + $value;
        $this->flushMetrics();
    }

    public function gauge(string $metric, float $value): void
    {
        $this->gauges[$metric] = $value;
        $this->flushMetrics();
    }

    /**
     * @template T
     * @param callable():T $operation
     * @return T
     */
    public function time(string $metric, callable $operation): mixed
    {
        $start = microtime(true);
        try {
            return $operation();
        } finally {
            $elapsed = microtime(true) - $start;
            $this->gauge($metric, $elapsed);
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function tail(int $limit = 10): array
    {
        if (!is_file($this->logFile)) {
            return [];
        }

        $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        $limit = max(1, $limit);
        $selected = array_slice($lines, -$limit);
        $entries = [];
        foreach ($selected as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $entries[] = $decoded;
            }
        }

        return $entries;
    }

    public function logFile(): string
    {
        return $this->logFile;
    }

    public function metricsFile(): ?string
    {
        return $this->metricsFile;
    }

    private function flushMetrics(): void
    {
        if ($this->metricsFile === null) {
            return;
        }

        $dir = dirname($this->metricsFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $lines = [];
        foreach ($this->counters as $metric => $value) {
            $lines[] = sprintf('%s %.0f', $metric, floor($value));
        }

        foreach ($this->gauges as $metric => $value) {
            $lines[] = sprintf('%s %.5f', $metric, $value);
        }

        file_put_contents($this->metricsFile, implode("\n", $lines));
    }
}
