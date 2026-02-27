<?php

namespace App\Services;

use App\Models\Leak;

class ThreatIntelService
{
    /**
     * Perform lightweight analysis on a leak and return tags/indicators.
     */
    public function analyze(Leak $leak): array
    {
        $tags = [];

        if ($leak->has_credentials) {
            $tags[] = 'credentials';
        }
        if ($leak->has_pii) {
            $tags[] = 'pii';
        }
        if ($leak->has_source_code) {
            $tags[] = 'source-code';
        }

        if ($leak->risk_score >= 80) {
            $tags[] = 'high-risk';
        } elseif ($leak->risk_score >= 50) {
            $tags[] = 'medium-risk';
        }

        return array_values(array_unique($tags));
    }
}
