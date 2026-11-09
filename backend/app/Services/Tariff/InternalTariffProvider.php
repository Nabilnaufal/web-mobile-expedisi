<?php

namespace App\Services\Tariff;

use App\Contracts\TariffProviderInterface;
use App\Models\Service;

class InternalTariffProvider implements TariffProviderInterface
{
    public function calculate(array $params): array
    {
        $serviceId = $params['service_id'];
        $weight = (float) $params['weight'];
        $length = isset($params['length']) ? (float) $params['length'] : null;
        $width = isset($params['width']) ? (float) $params['width'] : null;
        $height = isset($params['height']) ? (float) $params['height'] : null;

        $service = Service::find($serviceId);
        $serviceCode = $service ? strtoupper($service->code) : 'REG';

        $volumeDivisor = 4000;
        $volumeWeight = 0.0;
        if ($length && $width && $height) {
            $volumeWeight = ($length * $width * $height) / $volumeDivisor;
        }

        $billableWeight = max($weight, $volumeWeight);

        // Rumus darurat default jika API RajaOngkir offline
        $defaults = match ($serviceCode) {
            'EKO' => ['min' => 10000.0, 'rate' => 6000.0],
            default => ['min' => 15000.0, 'rate' => 9000.0], // REG
        };

        $calculated = $billableWeight * $defaults['rate'];
        $finalAmount = max($calculated, $defaults['min']);

        return [
            'reference_amount' => null,
            'internal_amount' => round($finalAmount, 2),
            'final_amount' => round($finalAmount, 2),
            'provider_source' => 'internal_fallback',
            'fallback_used' => true,
            'raw_response' => [
                'billable_weight' => $billableWeight,
                'volume_weight' => round($volumeWeight, 2),
            ],
        ];
    }
}
