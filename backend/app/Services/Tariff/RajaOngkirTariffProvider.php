<?php

namespace App\Services\Tariff;

use App\Contracts\TariffProviderInterface;
use App\Models\Region;
use App\Models\Service;
use App\Services\RajaOngkirService;

class RajaOngkirTariffProvider implements TariffProviderInterface
{
    public function __construct(
        protected RajaOngkirService $rajaOngkirService,
        protected InternalTariffProvider $internalTariffProvider
    ) {}

    public function calculate(array $params): array
    {
        $originRegion = Region::find($params['origin_region_id']);
        $destRegion = Region::find($params['destination_region_id']);
        $service = Service::find($params['service_id']);

        $internalResult = $this->internalTariffProvider->calculate($params);

        // If service is Trucking, RajaOngkir is not used as per PRD
        if ($service && strtoupper($service->code) === 'TRK') {
            return $internalResult;
        }

        $originDistrictId = $originRegion ? $this->rajaOngkirService->resolveDistrictId($originRegion) : null;
        $destDistrictId = $destRegion ? $this->rajaOngkirService->resolveDistrictId($destRegion) : null;
        $weightInGrams = (int) max(1000, round((float) $params['weight'] * 1000));

        if (!$originDistrictId || !$destDistrictId) {
            return array_merge($internalResult, [
                'fallback_used' => true,
                'provider_source' => 'internal_fallback',
            ]);
        }

        $rajaResult = $this->rajaOngkirService->getDistrictCost(
            $originDistrictId,
            $destDistrictId,
            $weightInGrams,
            $this->rajaOngkirService->courier(),
        );

        if (!$rajaResult || empty($rajaResult[0]['costs'])) {
            return array_merge($internalResult, [
                'fallback_used' => true,
                'provider_source' => 'internal_fallback',
            ]);
        }

        $costOptions = $rajaResult;
        $desiredService = match (strtoupper((string) $service?->code)) {
            'EKO' => 'OKE',
            'REG' => 'REG',
            default => null,
        };
        $selectedCost = collect($costOptions)
            ->first(fn (array $option) => $desiredService && strtoupper((string) ($option['service'] ?? '')) === $desiredService)
            ?? $costOptions[0];
        $referenceAmount = isset($selectedCost['cost']) ? (float) $selectedCost['cost'] : null;

        // PT. Antar Barang sets competitive final amount (either reference or internal)
        $finalAmount = $internalResult['internal_amount'];

        return [
            'reference_amount' => $referenceAmount,
            'internal_amount' => $internalResult['internal_amount'],
            'final_amount' => $finalAmount,
            'provider_source' => 'rajaongkir_reference',
            'fallback_used' => false,
            'raw_response' => [
                'rajaongkir' => [
                    'courier' => $selectedCost['code'] ?? $this->rajaOngkirService->courier(),
                    'service' => $selectedCost['service'] ?? null,
                    'description' => $selectedCost['description'] ?? null,
                    'etd' => $selectedCost['etd'] ?? null,
                    'reference_value' => $referenceAmount,
                ],
                'internal' => $internalResult['raw_response'] ?? null,
            ],
        ];
    }
}
