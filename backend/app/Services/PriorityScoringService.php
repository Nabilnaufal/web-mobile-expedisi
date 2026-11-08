<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Carbon\Carbon;

class PriorityScoringService
{
    /**
     * Calculate and save priority score for a shipment.
     *
     * @return array{
     *     service_score: int,
     *     urgency_score: int,
     *     waiting_score: int,
     *     weight_volume_score: int,
     *     total: int,
     *     calculated_at: string,
     * }
     */
    public function calculate(Shipment $shipment, bool $persist = true): array
    {
        $service = $shipment->service;
        $serviceCode = $service ? strtoupper($service->code) : 'REG';

        // 1. Service Score (Max 40)
        $serviceScore = match ($serviceCode) {
            'TRK' => 40,
            'REG' => 30,
            'EKO' => 20,
            default => 25,
        };

        // 2. Urgency Score (Max 30)
        $hasFailedAttempt = $shipment->statusHistories()
            ->where('new_status', ShipmentStatus::GAGAL_ANTAR->value)
            ->exists();

        if ($hasFailedAttempt) {
            $urgencyScore = 30; // Redelivery is highest urgency
        } else {
            $urgencyScore = 10;
        }

        // 3. Waiting Score (Max 15)
        $referenceTime = $shipment->received_at ?: $shipment->requested_at ?: $shipment->created_at;
        $hoursWaiting = $referenceTime ? Carbon::now()->diffInHours($referenceTime) : 0;

        if ($hoursWaiting >= 48) {
            $waitingScore = 15;
        } elseif ($hoursWaiting >= 24) {
            $waitingScore = 12;
        } elseif ($hoursWaiting >= 12) {
            $waitingScore = 8;
        } elseif ($hoursWaiting >= 6) {
            $waitingScore = 5;
        } else {
            $waitingScore = 3;
        }

        // 4. Weight/Volume Score (Max 15)
        $weight = (float) $shipment->weight;
        $volume = (float) ($shipment->volume_weight ?: 0);
        $effWeight = max($weight, $volume);

        if ($effWeight >= 100) {
            $weightVolumeScore = 15;
        } elseif ($effWeight >= 30) {
            $weightVolumeScore = 12;
        } elseif ($effWeight >= 10) {
            $weightVolumeScore = 8;
        } else {
            $weightVolumeScore = 5;
        }

        $total = $serviceScore + $urgencyScore + $waitingScore + $weightVolumeScore;

        $breakdown = [
            'service_score' => $serviceScore,
            'urgency_score' => $urgencyScore,
            'waiting_score' => $waitingScore,
            'weight_volume_score' => $weightVolumeScore,
            'total' => $total,
            'calculated_at' => Carbon::now()->toIso8601String(),
        ];

        if ($persist) {
            $shipment->update([
                'priority_score' => $total,
                'priority_breakdown' => $breakdown,
            ]);
        }

        return $breakdown;
    }

    /**
     * Recalculate priority scores for all shipments awaiting preparation/scheduling.
     */
    public function recalculateForQueue(): int
    {
        $shipments = Shipment::whereIn('current_status', [
            ShipmentStatus::DALAM_PERSIAPAN->value,
            ShipmentStatus::DALAM_SORTIR->value,
        ])->get();

        foreach ($shipments as $shipment) {
            $this->calculate($shipment);
        }

        return $shipments->count();
    }
}
