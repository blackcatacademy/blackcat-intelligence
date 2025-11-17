<?php

declare(strict_types=1);

namespace BlackCat\Intelligence\Config;

use InvalidArgumentException;

final class IntelligenceConfig
{
    /**
     * @param array<string,mixed> $payload
     */
    private function __construct(private array $payload)
    {
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException("Intelligence config missing: {$path}");
        }

        $data = require $path;
        if (!is_array($data)) {
            throw new InvalidArgumentException('Intelligence config must return array payload.');
        }

        $profileEnv = self::loadProfileEnv($data);
        $resolved = self::resolve($data, $profileEnv);
        return new self($resolved);
    }

    public function storageDir(): string
    {
        return (string)($this->payload['storage']['dir'] ?? (dirname(__DIR__, 2) . '/var/intelligence'));
    }

    public function telemetryLogFile(): string
    {
        return (string)($this->payload['telemetry']['log_file'] ?? (dirname(__DIR__, 2) . '/var/telemetry.ndjson'));
    }

    public function telemetryMetricsFile(): ?string
    {
        $file = $this->payload['telemetry']['metrics_file'] ?? (dirname(__DIR__, 2) . '/var/telemetry.prom');
        if ($file === null) {
            return null;
        }

        return (string)$file;
    }

    public function databaseDsn(): string
    {
        return (string)($this->payload['database']['dsn'] ?? '');
    }

    public function databaseSchema(): string
    {
        return (string)($this->payload['database']['schema'] ?? 'intelligence_signals');
    }

    public function authIssuer(): string
    {
        return (string)($this->payload['auth']['issuer'] ?? 'blackcat-auth');
    }

    public function authAudience(): string
    {
        return (string)($this->payload['auth']['audience'] ?? 'intelligence-api');
    }

    public function authToken(): string
    {
        return (string)($this->payload['auth']['token'] ?? '');
    }

    public function cryptoSigningKey(): string
    {
        return (string)($this->payload['crypto']['signing_key'] ?? '');
    }

    public function messagingTopic(): string
    {
        return (string)($this->payload['messaging']['topic'] ?? 'intelligence.events');
    }

    public function orchestratorWorkflow(): string
    {
        return (string)($this->payload['orchestrator']['workflow'] ?? 'intelligence.workflow.evaluate');
    }

    public function orchestratorManifestDir(): string
    {
        return (string)($this->payload['orchestrator']['manifest_dir'] ?? (dirname(__DIR__, 2) . '/var/workflows'));
    }

    /**
     * @return array<string,array{weight:float,threshold:float}>
     */
    public function riskProfiles(): array
    {
        $profiles = $this->payload['risk_profiles'] ?? [];
        if (!is_array($profiles)) {
            return [];
        }

        $result = [];
        foreach ($profiles as $name => $options) {
            $weight = (float)($options['weight'] ?? 1.0);
            $threshold = (float)($options['threshold'] ?? 50.0);
            $result[(string)$name] = [
                'weight' => $weight,
                'threshold' => $threshold,
            ];
        }

        return $result;
    }

    /**
     * @return array<string,mixed>
     */
    public function securityPolicies(): array
    {
        $security = $this->payload['security'] ?? [];
        if (!is_array($security)) {
            return [];
        }

        $trusted = $security['trusted_integrations'] ?? [];
        if (!is_array($trusted)) {
            $trusted = [];
        }

        $controls = $security['required_controls'] ?? [];
        if (!is_array($controls)) {
            $controls = [];
        }

        $trustedList = [];
        foreach ($trusted as $value) {
            $trustedList[] = (string)$value;
        }

        $controlMap = [];
        foreach ($controls as $key => $value) {
            $controlMap[(string)$key] = (string)$value;
        }

        return [
            'trusted_integrations' => $trustedList,
            'required_controls' => $controlMap,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public function export(): array
    {
        return $this->payload;
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function resolve(mixed $value, array $profileEnv): mixed
    {
        if (is_string($value)) {
            if (preg_match('/^\$\{env:([^}]+)}/', $value, $match)) {
                $key = $match[1];
                return $profileEnv[$key] ?? getenv($key) ?? '';
            }

            if (preg_match('/^\$\{file:([^}]+)}/', $value, $match)) {
                $file = $match[1];
                return is_file($file) ? trim((string)file_get_contents($file)) : '';
            }

            return $value;
        }

        if (is_array($value)) {
            $resolved = [];
            foreach ($value as $k => $inner) {
                $resolved[$k] = self::resolve($inner, $profileEnv);
            }

            return $resolved;
        }

        return $value;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,string>
     */
    private static function loadProfileEnv(array $payload): array
    {
        $profile = $payload['config_profile'] ?? null;
        if (!is_array($profile)) {
            return [];
        }

        $file = $profile['file'] ?? null;
        if (!is_string($file) || !is_file($file)) {
            return [];
        }

        $targetEnv = $profile['environment'] ?? null;
        $targetName = $profile['name'] ?? null;

        $autoload = dirname(__DIR__, 3) . '/blackcat-config/src/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }

        if (class_exists('\\BlackCat\\Config\\Config\\ProfileConfig')) {
            $profiles = \BlackCat\Config\Config\ProfileConfig::fromFile($file)->profiles();
            foreach ($profiles as $configProfile) {
                $matchesName = $targetName && method_exists($configProfile, 'name') && $configProfile->name() === $targetName;
                $matchesEnv = $targetEnv && method_exists($configProfile, 'environment') && $configProfile->environment() === $targetEnv;
                if ($matchesName || $matchesEnv) {
                    return method_exists($configProfile, 'env') ? $configProfile->env() : [];
                }
            }
        }

        $raw = require $file;
        if (!is_array($raw)) {
            return [];
        }

        foreach ($raw as $candidate) {
            $matchesName = $targetName && ($candidate['name'] ?? null) === $targetName;
            $matchesEnv = $targetEnv && ($candidate['environment'] ?? null) === $targetEnv;
            if ($matchesName || $matchesEnv) {
                $env = $candidate['env'] ?? [];
                if (!is_array($env)) {
                    return [];
                }

                $result = [];
                foreach ($env as $key => $value) {
                    $result[(string)$key] = (string)$value;
                }

                return $result;
            }
        }

        return [];
    }
}
