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

        if (!$rajaResult || empty($rajaResult)) {
            return array_merge($internalResult, [
                'fallback_used' => true,
                'provider_source' => 'internal_fallback',
            ]);
        }

        $costOptions = $rajaResult;
        $isEconomy = strtoupper((string) $service?->code) === 'EKO';
        $desiredService = match (strtoupper((string) $service?->code)) {
            'EKO' => 'OKE',
            'REG' => 'REG',
            default => null,
        };

        $selectedCost = collect($costOptions)
            ->first(fn (array $option) => $desiredService && strtoupper((string) ($option['service'] ?? '')) === $desiredService);

        if (!$selectedCost) {
            // Jika rute tersebut tidak menyediakan tier OKE dari kurir, pilih opsi tarif terendah
            $selectedCost = collect($costOptions)->sortBy('cost')->first() ?? ($costOptions[0] ?? []);
            $rawCost = isset($selectedCost['cost']) ? (float) $selectedCost['cost'] : null;
            if ($isEconomy && $rawCost && $rawCost > 0) {
                // Skema tarif ekonomis terjangkau (85% dari reguler)
                $referenceAmount = max(8000.0, round($rawCost * 0.85, -2));
            } else {
                $referenceAmount = $rawCost;
            }
        } else {
            $referenceAmount = isset($selectedCost['cost']) ? (float) $selectedCost['cost'] : null;
        }

        // Gunakan ongkir dari API RajaOngkir jika berhasil didapatkan, fallback ke internal jika null/0
        $finalAmount = ($referenceAmount && $referenceAmount > 0)
            ? $referenceAmount
            : $internalResult['internal_amount'];

        return [
            'reference_amount' => $referenceAmount,
            'internal_amount' => $internalResult['internal_amount'],
            'final_amount' => $finalAmount,
            'provider_source' => ($referenceAmount && $referenceAmount > 0) ? 'rajaongkir' : 'internal_fallback',
            'fallback_used' => !($referenceAmount && $referenceAmount > 0),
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
