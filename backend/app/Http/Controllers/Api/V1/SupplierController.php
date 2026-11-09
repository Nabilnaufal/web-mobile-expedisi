<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ShipmentStatus;
use App\Models\Region;
use App\Models\Shipment;
use App\Models\ShipmentStatusHistory;
use App\Models\SupplierNotificationRead;
use App\Models\SupplierProfile;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupplierController extends BaseApiController
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService,
        protected AuditLogService $auditLogService
    ) {}

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->supplierProfile ?: $user->supplierProfile()->create([
            'contact_name' => $user->name,
            'phone' => $user->phone ?: '',
            'address' => '',
        ]);

        return $this->successResponse([
            'user' => $this->userPayload($user),
            'profile' => $profile->load('region'),
        ], 'Profil supplier berhasil dimuat');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => 'nullable|string',
            'password' => 'nullable|string|min:8|confirmed',
            'phone' => 'nullable|string|max:30',
            'company_name' => 'nullable|string|max:255',
            'contact_name' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:2000',
            'region_id' => 'nullable|exists:regions,id',
        ]);

        $emailChanged = array_key_exists('email', $validated) && $validated['email'] !== $user->email;
        $passwordChanged = !empty($validated['password']);

        if (($emailChanged || $passwordChanged) && (!isset($validated['current_password']) || !Hash::check($validated['current_password'], $user->password))) {
            throw ValidationException::withMessages([
                'current_password' => ['Masukkan password saat ini untuk mengubah email atau password.'],
            ]);
        }

        $oldUser = $user->only(['name', 'email', 'phone']);
        $userData = array_intersect_key($validated, array_flip(['name', 'email', 'phone']));
        if ($passwordChanged) {
            $userData['password'] = Hash::make($validated['password']);
        }
        if (!empty($userData)) {
            $user->update($userData);
        }

        $profileData = array_intersect_key($validated, array_flip(['company_name', 'contact_name', 'phone', 'address', 'region_id']));
        $profile = $user->supplierProfile ?: $user->supplierProfile()->create([
            'contact_name' => $user->name,
            'phone' => $user->phone ?: '',
            'address' => '',
        ]);
        if (!empty($profileData)) {
            $profile->update($profileData);
        }

        $this->auditLogService->log('supplier.profile_updated', $user, $oldUser, [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'password_changed' => $passwordChanged,
        ], $user, $request);

        return $this->successResponse([
            'user' => $this->userPayload($user->fresh()),
            'profile' => $profile->fresh()->load('region'),
        ], 'Profil supplier berhasil diperbarui');
    }

    private function userPayload($user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'role_label' => $user->role->label(),
            'phone' => $user->phone,
            'is_active' => $user->is_active,
        ];
    }

    public function notifications(Request $request): JsonResponse
    {
        $notificationStatuses = [
            ShipmentStatus::MENUNGGU_PICKUP->value,
            ShipmentStatus::BERHASIL_PICKUP->value,
            ShipmentStatus::DALAM_PENGIRIMAN->value,
            ShipmentStatus::DITERIMA->value,
        ];

        $histories = ShipmentStatusHistory::query()
            ->with('shipment:id,tracking_number,item_name,recipient_name')
            ->whereHas('shipment', fn ($query) => $query->where('supplier_id', $request->user()->id))
            ->whereIn('new_status', $notificationStatuses)
            ->whereNotExists(function ($query) use ($request) {
                $query->selectRaw('1')
                    ->from('supplier_notification_reads')
                    ->whereColumn('supplier_notification_reads.shipment_status_history_id', 'shipment_status_histories.id')
                    ->where('supplier_notification_reads.user_id', $request->user()->id);
            })
            ->orderByDesc('changed_at')
            ->limit(min((int) $request->query('limit', 20), 50))
            ->get();

        $messages = [
            ShipmentStatus::MENUNGGU_PICKUP->value => ['Permintaan pickup berhasil dibuat', 'Permintaan penjemputan sudah masuk ke antrean operasional.'],
            ShipmentStatus::BERHASIL_PICKUP->value => ['Paket berhasil di-pickup', 'Paket telah diambil oleh kurir dan sedang menuju gudang pusat.'],
            ShipmentStatus::DALAM_PENGIRIMAN->value => ['Paket dalam perjalanan', 'Paket telah dimuat di armada dan sedang dalam proses pengiriman.'],
            ShipmentStatus::DITERIMA->value => ['Paket telah diterima customer', 'Paket sudah diserahkan dan diterima oleh customer.'],
        ];

        return $this->successResponse(
            $histories->map(function (ShipmentStatusHistory $history) use ($messages) {
                $status = $history->new_status->value;
                [$title, $message] = $messages[$status] ?? ['Status paket diperbarui', 'Status paket mengalami perubahan.'];

                return [
                    'id' => $history->id,
                    'status' => $status,
                    'title' => $title,
                    'message' => $message,
                    'tracking_number' => $history->shipment?->tracking_number,
                    'item_name' => $history->shipment?->item_name,
                    'recipient_name' => $history->shipment?->recipient_name,
                    'changed_at' => $history->changed_at?->toIso8601String(),
                ];
            })->values(),
            'Notifikasi supplier berhasil dimuat'
        );
    }

    public function markNotificationRead(Request $request, ShipmentStatusHistory $history): JsonResponse
    {
        $isSupplierShipment = $history->shipment()
            ->where('supplier_id', $request->user()->id)
            ->exists();

        if (!$isSupplierShipment || !in_array($history->new_status->value, [
            ShipmentStatus::MENUNGGU_PICKUP->value,
            ShipmentStatus::BERHASIL_PICKUP->value,
            ShipmentStatus::DALAM_PENGIRIMAN->value,
            ShipmentStatus::DITERIMA->value,
        ], true)) {
            return $this->errorResponse('Notifikasi tidak ditemukan.', [], 'NOT_FOUND', 404);
        }

        SupplierNotificationRead::firstOrCreate([
            'user_id' => $request->user()->id,
            'shipment_status_history_id' => $history->id,
        ], ['read_at' => now()]);

        return $this->successResponse([], 'Notifikasi ditandai sudah dibaca');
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
