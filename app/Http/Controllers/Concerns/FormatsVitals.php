<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Vital;

trait FormatsVitals
{
    /**
     * @return array<string, mixed>
     */
    private function formatVitals(Vital $vital): array
    {
        return [
            'recorded_at' => $vital->recorded_at->toIso8601String(),
            'age_years' => $vital->age_years,
            'temperature_c' => $vital->temperature_c,
            'pulse_rate' => $vital->pulse_rate,
            'respiratory_rate' => $vital->respiratory_rate,
            'systolic_bp' => $vital->systolic_bp,
            'diastolic_bp' => $vital->diastolic_bp,
            'oxygen_saturation' => $vital->oxygen_saturation,
            'weight_kg' => $vital->weight_kg,
            'height_cm' => $vital->height_cm,
            'pain_score' => $vital->pain_score,
            'abnormal_flags' => $vital->abnormal_flags ?? [],
            'notes' => $vital->notes,
        ];
    }
}
