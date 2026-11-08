<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Shipment;
use App\Models\Region;
use App\Models\SupplierProfile;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SupplierController extends BaseApiController
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService
    ) {}

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->supplierProfile ?: $user->supplierProfile()->create([
            'contact_name' => $user->name,
            'phone' => $user->phone ?: '',
            'address' => '',
        ]);

        return $this->successResponse($profile->load('region'), 'Profil supplier berhasil dimuat');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'company_name' => 'nullable|string|max:255',
            'contact_name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'address' => 'required|string',
            'region_id' => 'nullable|exists:regions,id',
        ]);

        $profile = SupplierProfile::updateOrCreate(
            ['user_id' => $user->id],
            $validated
        );

        return $this->successResponse($profile->load('region'), 'Profil supplier berhasil diperbarui');
    }

    public function shipments(Request $request): JsonResponse
    {
        $user = $request->user();
        $shipments = Shipment::with(['service', 'originRegion', 'destinationRegion', 'customer', 'billing'])
            ->where('supplier_id', $user->id)
            ->orderBy('requested_at', 'desc')
            ->paginate($request->query('per_page', 15));

        return $this->successResponse($shipments->items(), 'Daftar pengiriman berhasil dimuat', 200, [
            'current_page' => $shipments->currentPage(),
            'total' => $shipments->total(),
            'per_page' => $shipments->perPage(),
            'last_page' => $shipments->lastPage(),
        ]);
    }

    public function resolveDestinationRegion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'raja_destination_id' => 'required|integer|min:1',
            'province_name' => 'required|string|max:100',
            'city_name' => 'required|string|max:150',
            'district_name' => 'required|string|max:150',
        ]);

        $allowed = collect(config('logistics.active_provinces', []))
            ->map(fn (string $name) => $this->normalizeProvince($name));
        if (!$allowed->contains($this->normalizeProvince($validated['province_name']))) {
            return $this->errorResponse('Provinsi tersebut tidak termasuk wilayah layanan.', [], 'OUT_OF_SERVICE_AREA', 422);
        }

        $region = Region::firstOrCreate(
            [
                'external_provider_id' => (string) $validated['raja_destination_id'],
                'district_name' => $validated['district_name'],
                'city_name' => $validated['city_name'],
            ],
            [
                'province_name' => $validated['province_name'],
                'zone_code' => 'RAJA_' . $validated['raja_destination_id'],
                'route_sequence' => 1,
                'is_active' => true,
            ]
        );

        return $this->successResponse($region, 'Wilayah tujuan berhasil dipilih');
    }

    private function normalizeProvince(string $value): string
    {
        return str_replace(['NANGGROE ACEH DARUSSALAM (NAD)', 'KEP. '], ['ACEH', 'KEPULAUAN '], strtoupper(trim($value)));
    }

    public function createShipment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'origin_region_id' => 'required|exists:regions,id',
            'destination_region_id' => 'required|exists:regions,id',
            'customer_id' => 'nullable|exists:users,id',
            'sender_name' => 'nullable|string|max:255',
            'sender_phone' => 'nullable|string|max:30',
            'pickup_address' => 'required|string|max:2000',
            'pickup_latitude' => 'required|numeric|between:-90,90',
            'pickup_longitude' => 'required|numeric|between:-180,180',
            'delivery_address' => 'nullable|string|max:2000',
            'delivery_latitude' => 'nullable|numeric|between:-90,90|required_with:delivery_longitude',
            'delivery_longitude' => 'nullable|numeric|between:-180,180|required_with:delivery_latitude',
            'recipient_name' => 'nullable|string|max:255',
            'recipient_phone' => 'nullable|string|max:30',
            'item_name' => 'required|string|max:255',
            'quantity' => 'nullable|integer|min:1',
            'weight' => 'required|numeric|min:0.1',
            'length' => 'nullable|numeric|min:1',
            'width' => 'nullable|numeric|min:1',
            'height' => 'nullable|numeric|min:1',
        ]);

        $hub = config('logistics.hub');
        $distance = $this->distanceInKm(
            (float) $hub['latitude'],
            (float) $hub['longitude'],
            (float) $validated['pickup_latitude'],
            (float) $validated['pickup_longitude'],
        );

        if ($distance > (float) config('logistics.pickup.max_distance_km')) {
            throw ValidationException::withMessages([
                'pickup_latitude' => sprintf('Lokasi pickup berada %.1f km dari DC MMTC, melebihi jangkauan 30 km.', $distance),
            ]);
        }

        $validated['pickup_distance_km'] = round($distance, 2);

        $shipment = $this->shipmentService->createShipment($validated, $request->user());

        return $this->successResponse($shipment, 'Permintaan pengiriman berhasil dibuat', 201);
    }

    private function distanceInKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;

        return $earthRadiusKm * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function showShipment(Request $request, Shipment $shipment): JsonResponse
    {
        if ($shipment->supplier_id !== $request->user()->id) {
            return $this->errorResponse('Akses ditolak. Pengiriman ini bukan milik Anda.', [], 'FORBIDDEN', 403);
        }

        return $this->successResponse(
            $shipment->load(['service', 'originRegion', 'destinationRegion', 'billing', 'statusHistories']),
            'Detail pengiriman berhasil dimuat'
        );
    }

    public function tracking(Request $request, Shipment $shipment): JsonResponse
    {
        if ($shipment->supplier_id !== $request->user()->id) {
            return $this->errorResponse('Akses ditolak. Pengiriman ini bukan milik Anda.', [], 'FORBIDDEN', 403);
        }

        $tracking = $this->trackingService->track($shipment->tracking_number);

        return $this->successResponse($tracking, 'Data tracking pengiriman berhasil dimuat');
    }

    public function billing(Request $request, Shipment $shipment): JsonResponse
    {
        if ($shipment->supplier_id !== $request->user()->id) {
            return $this->errorResponse('Akses ditolak. Pengiriman ini bukan milik Anda.', [], 'FORBIDDEN', 403);
        }

        $billing = $shipment->billing()->first();

        return $this->successResponse($billing, 'Data tagihan berhasil dimuat');
    }
}
