<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ShipmentStatus;
use App\Models\CustomerProfile;
use App\Models\Shipment;
use App\Services\ShipmentStatusService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends BaseApiController
{
    public function __construct(
        protected TrackingService $trackingService,
        protected ShipmentStatusService $statusService
    ) {}

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->customerProfile ?: $user->customerProfile()->create([
            'name' => $user->name,
            'phone' => $user->phone ?: '',
            'address' => '',
        ]);

        return $this->successResponse($profile->load('region'), 'Profil pelanggan berhasil dimuat');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'address' => 'required|string',
            'region_id' => 'nullable|exists:regions,id',
        ]);

        $profile = CustomerProfile::updateOrCreate(
            ['user_id' => $user->id],
            $validated
        );

        return $this->successResponse($profile->load('region'), 'Profil pelanggan berhasil diperbarui');
    }

    public function track(string $trackingNumber): JsonResponse
    {
        $result = $this->trackingService->track($trackingNumber);

        return $this->successResponse($result, 'Data pelacakan resi berhasil ditemukan');
    }

    public function confirmReceipt(Request $request, string $trackingNumber): JsonResponse
    {
        $shipment = Shipment::where('tracking_number', $trackingNumber)->firstOrFail();

        if ($shipment->current_status !== ShipmentStatus::DALAM_PENGIRIMAN) {
            return $this->errorResponse(
                "Konfirmasi penerimaan hanya dapat dilakukan jika paket berstatus 'dalam_pengiriman'. Status saat ini: '{$shipment->current_status->value}'.",
                [],
                'ILLEGAL_STATUS_TRANSITION',
                409
            );
        }

        $validated = $request->validate([
            'note' => 'nullable|string',
        ]);

        $updated = $this->statusService->transition(
            $shipment,
            ShipmentStatus::DITERIMA,
            $request->user(),
            [
                'note' => $validated['note'] ?? 'Penerimaan barang telah dikonfirmasi oleh penerima/customer.',
                'source' => 'web',
            ]
        );

        return $this->successResponse($updated, 'Penerimaan barang berhasil dikonfirmasi');
    }
}
