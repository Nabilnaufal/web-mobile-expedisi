<?php

namespace App\Services;

use App\Models\RateQuote;
use App\Models\Service;
use App\Services\Tariff\InternalTariffProvider;
use App\Services\Tariff\RajaOngkirTariffProvider;
use Carbon\Carbon;

class TariffCalculationService
{
    public function __construct(
        protected InternalTariffProvider $internalProvider,
        protected RajaOngkirTariffProvider $rajaOngkirProvider
    ) {}

    public function calculateQuote(array $data, ?int $userId = null): RateQuote
    {
        $service = Service::findOrFail($data['service_id']);
        $isTrucking = strtoupper($service->code) === 'TRK' || str_contains(strtolower($service->name), 'trucking');

        if ($isTrucking) {
            $result = $this->internalProvider->calculate($data);
        } else {
            $result = $this->rajaOngkirProvider->calculate($data);
        }

        return RateQuote::create([
            'user_id' => $userId,
            'origin_region_id' => $data['origin_region_id'],
            'destination_region_id' => $data['destination_region_id'],
            'service_id' => $data['service_id'],
            'weight' => $data['weight'],
            'length' => $data['length'] ?? null,
            'width' => $data['width'] ?? null,
            'height' => $data['height'] ?? null,
            'reference_amount' => $result['reference_amount'] ?? null,
            'internal_amount' => $result['internal_amount'],
            'final_amount' => $result['final_amount'],
            'provider_source' => $result['provider_source'],
            'fallback_used' => $result['fallback_used'],
            'request_payload' => $data,
            'response_payload' => $result['raw_response'] ?? null,
            'expires_at' => Carbon::now()->addDays(3),
        ]);
    }
}
