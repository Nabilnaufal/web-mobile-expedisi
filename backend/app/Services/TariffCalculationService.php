<?php

namespace App\Services;

use App\Models\Region;
use App\Models\Service;
use App\Services\Tariff\InternalTariffProvider;
use App\Services\Tariff\RajaOngkirTariffProvider;
use Carbon\Carbon;
use Illuminate\Support\Fluent;

class TariffCalculationService
{
    public function __construct(
        protected InternalTariffProvider $internalProvider,
        protected RajaOngkirTariffProvider $rajaOngkirProvider
    ) {}

    public function calculateQuote(array $data, ?int $userId = null): Fluent
    {
        // Semua layanan dihitung melalui RajaOngkir live provider
        // dengan fallback matematis otomatis jika provider offline.
        $result = $this->rajaOngkirProvider->calculate($data);

        $service = Service::find($data['service_id']);
        $originRegion = Region::find($data['origin_region_id']);
        $destinationRegion = Region::find($data['destination_region_id']);

        return new Fluent([
            'id' => null,
            'user_id' => $userId,
            'origin_region_id' => $data['origin_region_id'],
            'destination_region_id' => $data['destination_region_id'],
            'service_id' => $data['service_id'],
            'weight' => (float) $data['weight'],
            'length' => $data['length'] ?? null,
            'width' => $data['width'] ?? null,
            'height' => $data['height'] ?? null,
            'reference_amount' => $result['reference_amount'] ?? null,
            'internal_amount' => (float) $result['internal_amount'],
            'final_amount' => (float) $result['final_amount'],
            'shipping_cost' => (float) $result['final_amount'],
            'provider_source' => $result['provider_source'],
            'fallback_used' => (bool) $result['fallback_used'],
            'request_payload' => $data,
            'response_payload' => $result['raw_response'] ?? null,
            'service' => $service,
            'originRegion' => $originRegion,
            'destinationRegion' => $destinationRegion,
            'expires_at' => Carbon::now()->addDays(3),
        ]);
    }
}
