<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Region;
use App\Models\Service;
use App\Services\RajaOngkirService;
use App\Services\TariffCalculationService;
use App\Services\TrackingService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PublicController extends BaseApiController
{
    public function __construct(
        protected TariffCalculationService $tariffService,
        protected TrackingService $trackingService,
        protected RajaOngkirService $rajaOngkirService
    ) {}

    public function searchRegions(Request $request): JsonResponse
    {
        $query = Region::where('is_active', true)
            ->whereIn('province_name', config('logistics.active_provinces'));

        if ($q = $request->query('q')) {
            $query->where(function ($b) use ($q) {
                $b->where('province_name', 'like', "%{$q}%")
                  ->orWhere('city_name', 'like', "%{$q}%")
                  ->orWhere('district_name', 'like', "%{$q}%")
                  ->orWhere('village_name', 'like', "%{$q}%");
            });
        }

        if ($province = $request->query('province')) {
            $query->where('province_name', 'like', "%{$province}%");
        }

        if ($city = $request->query('city')) {
            $query->where('city_name', 'like', "%{$city}%");
        }

        $regions = $query->limit(50)->get();

        return $this->successResponse($regions, 'Pencarian wilayah berhasil');
    }

    public function services(): JsonResponse
    {
        return $this->successResponse(
            Service::query()->where('active', true)->orderBy('name')->get(),
            'Daftar layanan aktif berhasil dimuat'
        );
    }

    public function operationalConfig(): JsonResponse
    {
        return $this->successResponse([
            'distribution_center' => config('logistics.hub'),
            'pickup_max_distance_km' => config('logistics.pickup.max_distance_km'),
        ], 'Konfigurasi operasional berhasil dimuat');
    }

    public function rajaProvinces(): JsonResponse
    {
        $allowed = collect(config('logistics.active_provinces', []))
            ->map(fn (string $name) => $this->normalizeRegionName($name));
        $provinces = collect($this->rajaOngkirService->searchProvinces() ?: [])
            ->filter(fn (array $province) => $allowed->contains($this->normalizeRegionName($province['name'] ?? '')))
            ->values();

        return $this->successResponse($provinces, 'Daftar provinsi layanan berhasil dimuat');
    }

    public function rajaCities(Request $request, int $provinceId): JsonResponse
    {
        $provinceName = $request->query('province_name', '');
        $allowed = collect(config('logistics.active_provinces', []))
            ->map(fn (string $name) => $this->normalizeRegionName($name));

        if (!$allowed->contains($this->normalizeRegionName($provinceName))) {
            return $this->errorResponse('Provinsi tersebut tidak termasuk wilayah layanan.', [], 'OUT_OF_SERVICE_AREA', 422);
        }

        return $this->successResponse(
            $this->rajaOngkirService->searchCitiesByProvince($provinceId) ?: [],
            'Daftar kota berhasil dimuat'
        );
    }

    public function rajaDistricts(int $cityId): JsonResponse
    {
        return $this->successResponse(
            $this->rajaOngkirService->searchDistrictsByCity($cityId) ?: [],
            'Daftar kecamatan berhasil dimuat'
        );
    }

    public function geocodeSearch(Request $request): JsonResponse
    {
        $query = $request->validate([
            'q' => 'required|string|min:3|max:200',
        ])['q'];

        $response = Http::timeout(8)
            ->acceptJson()
            ->withHeaders(['User-Agent' => 'PT. Antar Barang/1.0'])
            ->get('https://nominatim.openstreetmap.org/search', [
                'q' => $query,
                'format' => 'jsonv2',
                'addressdetails' => 1,
                'limit' => 5,
                'countrycodes' => 'id',
            ]);

        if (!$response->successful()) {
            return $this->errorResponse('Pencarian lokasi sedang tidak tersedia.', [], 'GEOCODING_UNAVAILABLE', 502);
        }

        return $this->successResponse(
            collect($response->json())->map(fn (array $place) => [
                'display_name' => $place['display_name'] ?? '',
                'latitude' => (float) ($place['lat'] ?? 0),
                'longitude' => (float) ($place['lon'] ?? 0),
                'address' => $place['address'] ?? [],
            ])->values(),
            'Lokasi berhasil dicari'
        );
    }

    public function geocodeReverse(Request $request): JsonResponse
    {
        $coordinates = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
        ]);

        $response = Http::timeout(8)
            ->acceptJson()
            ->withHeaders(['User-Agent' => 'PT. Antar Barang/1.0'])
            ->get('https://nominatim.openstreetmap.org/reverse', [
                'lat' => $coordinates['lat'],
                'lon' => $coordinates['lon'],
                'format' => 'jsonv2',
                'addressdetails' => 1,
                'zoom' => 18,
            ]);

        if (!$response->successful()) {
            return $this->errorResponse('Alamat lokasi belum dapat dibaca dari peta.', [], 'GEOCODING_UNAVAILABLE', 502);
        }

        $place = $response->json();

        return $this->successResponse([
            'display_name' => $place['display_name'] ?? '',
            'latitude' => (float) ($place['lat'] ?? $coordinates['lat']),
            'longitude' => (float) ($place['lon'] ?? $coordinates['lon']),
            'address' => $place['address'] ?? [],
        ], 'Alamat lokasi berhasil dibaca');
    }

    private function normalizeRegionName(string $value): string
    {
        return str_replace(['NANGGROE ACEH DARUSSALAM (NAD)', 'KEP. '], ['ACEH', 'KEPULAUAN '], strtoupper(trim($value)));
    }

    public function quoteTariff(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'origin_region_id' => 'required|exists:regions,id',
            'destination_region_id' => 'required|exists:regions,id',
            'service_id' => 'required|exists:services,id',
            'weight' => 'required|numeric|min:0.1',
            'length' => 'nullable|numeric|min:1',
            'width' => 'nullable|numeric|min:1',
            'height' => 'nullable|numeric|min:1',
        ]);

        $quote = $this->tariffService->calculateQuote($validated, auth('sanctum')->id());
        $providerEstimate = $quote->response_payload['rajaongkir'] ?? [];

        return $this->successResponse([
            'quote_id' => $quote->id,
            'origin' => $quote->originRegion?->full_name,
            'destination' => $quote->destinationRegion?->full_name,
            'service' => [
                'id' => $quote->service?->id,
                'name' => $quote->service?->name,
                'code' => $quote->service?->code,
                'estimated_days' => $providerEstimate['etd'] ?? $quote->service?->estimated_days,
            ],
            'weight' => (float) $quote->weight,
            'shipping_cost' => (float) $quote->final_amount,
            'reference_cost' => $quote->reference_amount ? (float) $quote->reference_amount : null,
            'tariff_source' => $quote->provider_source,
            'fallback_used' => (bool) $quote->fallback_used,
            'reference_service' => $providerEstimate['service'] ?? null,
            'expires_at' => $quote->expires_at?->toIso8601String(),
        ], 'Estimasi tarif berhasil dihitung');
    }

    public function track(string $trackingNumber): JsonResponse
    {
        try {
            $result = $this->trackingService->track($trackingNumber);
            return $this->successResponse($result, 'Data pelacakan resi berhasil ditemukan');
        } catch (ModelNotFoundException $e) {
            return $this->errorResponse('Nomor resi tidak ditemukan.', [], 'NOT_FOUND', 404);
        }
    }
}
