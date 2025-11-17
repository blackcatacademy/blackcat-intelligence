<?php

declare(strict_types=1);

namespace BlackCat\Intelligence\Runtime;

use BlackCat\Intelligence\Config\IntelligenceConfig;
use BlackCat\Intelligence\Telemetry\IntelligenceTelemetry;

final class InsightEngine
{
    public function __construct(private readonly IntelligenceConfig $config, private readonly IntelligenceTelemetry $telemetry)
    {
    }

    /**
     * @param array<int,array<string,mixed>> $signals
     * @return array<string,mixed>
     */
    public function scoreSignals(array $signals): array
    {
        $profiles = [];
        $signalsByProfile = [];
        foreach ($signals as $signal) {
            $profile = (string)($signal['profile'] ?? 'default');
            $score = $this->scoreSignal($signal);
            $profiles[$profile] = ($profiles[$profile] ?? 0.0) + $score;
            $signalsByProfile[$profile][] = [
                'id' => (string)($signal['id'] ?? ''),
                'score' => $score,
                'severity' => (int)($signal['severity'] ?? 1),
                'confidence' => (float)($signal['confidence'] ?? 0.5),
            ];
        }

        $configuredProfiles = $this->config->riskProfiles();
        $allProfiles = array_unique(array_merge(array_keys($profiles), array_keys($configuredProfiles)));
        sort($allProfiles);

        $resultProfiles = [];
        $overall = 0.0;
        foreach ($allProfiles as $profile) {
            $weight = $configuredProfiles[$profile]['weight'] ?? 1.0;
            $threshold = $configuredProfiles[$profile]['threshold'] ?? 0.0;
            $rawScore = $profiles[$profile] ?? 0.0;
            $score = round($rawScore * $weight, 2);
            $status = $threshold > 0.0 && $score >= $threshold ? 'alert' : 'ok';

            $resultProfiles[$profile] = [
                'score' => $score,
                'threshold' => $threshold,
                'status' => $status,
                'weight' => $weight,
                'signals' => array_values($signalsByProfile[$profile] ?? []),
            ];
            $overall += $score;
        }

        $overall = round($overall, 2);
        $recommendation = $overall >= 100 ? 'block' : ($overall >= 60 ? 'review' : 'allow');

        $result = [
            'signals_evaluated' => count($signals),
            'overall_score' => $overall,
            'recommendation' => $recommendation,
            'profiles' => $resultProfiles,
        ];

        $this->telemetry->record('insights.scored', [
            'signal_count' => $result['signals_evaluated'],
            'overall_score' => $overall,
            'recommendation' => $recommendation,
        ]);
        $this->telemetry->gauge('intelligence_overall_score', (float)$overall);

        return $result;
    }

    /**
     * @param array<string,mixed> $signal
     */
    private function scoreSignal(array $signal): float
    {
        $severity = (int)($signal['severity'] ?? 1);
        $severity = max(1, min(5, $severity));
        $confidence = (float)($signal['confidence'] ?? 0.5);
        $confidence = max(0.0, min(1.0, $confidence));
        $attributes = $signal['attributes'] ?? [];
        $recency = 1.0;
        $criticalBoost = 0.0;
        if (is_array($attributes)) {
            $recency = (float)($attributes['recency'] ?? 1.0);
            $recency = max(0.1, min(1.0, $recency));
            $criticalBoost = !empty($attributes['critical']) ? 15.0 : 0.0;
        }

        $score = ($severity * 12.0) + ($confidence * 50.0) + ($recency * 10.0) + $criticalBoost;
        return round($score, 2);
    }
}
