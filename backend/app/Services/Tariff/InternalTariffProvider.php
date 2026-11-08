<?php

namespace App\Services\Tariff;

use App\Contracts\TariffProviderInterface;
use App\Models\InternalTariff;
use App\Models\Service;

class InternalTariffProvider implements TariffProviderInterface
{
    public function calculate(array $params): array
    {
        $originRegionId = $params['origin_region_id'];
        $destinationRegionId = $params['destination_region_id'];
        $serviceId = $params['service_id'];
        $weight = (float) $params['weight'];
        $length = isset($params['length']) ? (float) $params['length'] : null;
        $width = isset($params['width']) ? (float) $params['width'] : null;
        $height = isset($params['height']) ? (float) $params['height'] : null;

        $tariff = InternalTariff::where('service_id', $serviceId)
            ->where('destination_region_id', $destinationRegionId)
            ->where('active', true)
            ->first();

        if (!$tariff && $originRegionId) {
            $tariff = InternalTariff::where('service_id', $serviceId)
                ->where('origin_region_id', $originRegionId)
                ->where('active', true)
                ->first();
        }

        if (!$tariff) {
            $tariff = InternalTariff::where('service_id', $serviceId)
                ->where('active', true)
                ->first();
        }

        $service = Service::find($serviceId);
        $serviceCode = $service ? strtoupper($service->code) : 'REG';

        $volumeDivisor = $tariff?->volume_divisor ?: 4000;
        $volumeWeight = 0.0;
        if ($length && $width && $height) {
            $volumeWeight = ($length * $width * $height) / $volumeDivisor;
        }

        $billableWeight = max($weight, $volumeWeight);
        if ($tariff && $tariff->minimum_weight && $billableWeight < (float) $tariff->minimum_weight) {
            $billableWeight = (float) $tariff->minimum_weight;
        }

        if ($tariff) {
            $minimumCharge = (float) $tariff->minimum_charge;
            $ratePerKg = (float) ($tariff->rate_per_kg ?: 10000);
            $surcharge = (float) ($tariff->surcharge ?: 0);

            $calculated = ($billableWeight * $ratePerKg) + $surcharge;
            $finalAmount = max($calculated, $minimumCharge);
        } else {
            // Default pricing model based on service
            $defaults = match ($serviceCode) {
                'EKO' => ['min' => 10000.0, 'rate' => 6000.0],
                'TRK' => ['min' => 150000.0, 'rate' => 3500.0],
                default => ['min' => 15000.0, 'rate' => 9000.0], // REG
            };

            $calculated = $billableWeight * $defaults['rate'];
            $finalAmount = max($calculated, $defaults['min']);
        }

        return [
            'reference_amount' => null,
            'internal_amount' => round($finalAmount, 2),
            'final_amount' => round($finalAmount, 2),
            'provider_source' => 'internal',
            'fallback_used' => false,
            'raw_response' => [
                'billable_weight' => $billableWeight,
                'volume_weight' => round($volumeWeight, 2),
            ],
        ];
    }
}
