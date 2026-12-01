<?php

namespace App\Services;

class EnvironmentalEvaluator
{
    public function evaluate(float $value, ?float $lower, ?float $upper, float $band, bool $notApplicable = false): string
    {
        if ($notApplicable) {
            return 'not_applicable';
        }

        if (($lower !== null && $value < $lower) || ($upper !== null && $value > $upper)) {
            return 'outside_limit';
        }

        $near = match (true) {
            $lower !== null && $upper !== null => min($value - $lower, $upper - $value) <= ($upper - $lower) * $band,
            $upper !== null => $value >= $upper * (1 - $band),
            $lower !== null => $value <= $lower * (1 + $band),
            default => false,
        };

        return $near ? 'near_limit' : 'within_limit';
    }
}
