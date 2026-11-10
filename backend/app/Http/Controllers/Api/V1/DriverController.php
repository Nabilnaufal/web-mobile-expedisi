<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ManifestStatus;
use App\Enums\ShipmentStatus;
use App\Enums\VehicleStatus;
use App\Models\DriverProfile;
use App\Models\Manifest;
use App\Models\Shipment;
use App\Services\ShipmentStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverController extends BaseApiController
{
    public function __construct(
        protected ShipmentStatusService $statusService
    ) {}

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->driverProfile ?: $user->driverProfile()->create([
            'employee_code' => 'DRV-' . str_pad($user->id, 4, '0', STR_PAD_LEFT),
            'phone' => $user->phone ?: '',
            'is_available' => true,
        ]);

        return $this->successResponse($profile, 'Profil driver berhasil dimuat');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'phone' => 'sometimes|required|string|max:30',
            'address' => 'nullable|string',
            'license_number' => 'nullable|string|max:50',
            'is_available' => 'nullable|boolean',
        ]);

        $profile = DriverProfile::updateOrCreate(
            ['user_id' => $user->id],
            $validated
        );

        return $this->successResponse($profile, 'Profil driver berhasil diperbarui');
    }

    public function assignments(Request $request): JsonResponse
    {
        $user = $request->user();
        $manifests = Manifest::with(['vehicle', 'items.shipment.destinationRegion'])
            ->where('driver_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->successResponse($manifests, 'Daftar penugasan driver berhasil dimuat');
    }

    public function showAssignment(Request $request, Manifest $manifest): JsonResponse
    {
        if ($manifest->driver_id !== $request->user()->id) {
            return $this->errorResponse('Akses ditolak. Manifest ini tidak ditugaskan kepada Anda.', [], 'FORBIDDEN', 403);
        }

        return $this->successResponse(
            $manifest->load(['vehicle', 'items.shipment.destinationRegion']),
            'Detail penugasan berhasil dimuat'
        );
    }

    public function showShipment(Request $request, Shipment $shipment): JsonResponse
    {
        $isAssigned = $shipment->manifestItems()
            ->whereHas('manifest', fn ($q) => $q->where('driver_id', $request->user()->id))
            ->exists();

        if (!$isAssigned) {
            return $this->errorResponse('Akses ditolak. Paket ini bukan bagian dari manifest penugasan Anda.', [], 'FORBIDDEN', 403);
        }

        return $this->successResponse(
            $shipment->load(['destinationRegion', 'service']),
            'Detail paket berhasil dimuat'
        );
    }

    public function scanShipment(Request $request, string $trackingNumber): JsonResponse
    {
        $shipment = Shipment::with(['destinationRegion', 'service'])
            ->where('tracking_number', $trackingNumber)
            ->first();

        if (!$shipment) {
            return $this->errorResponse('Nomor resi tidak ditemukan.', [], 'NOT_FOUND', 404);
        }

        $isPickup = in_array($shipment->current_status, [
            ShipmentStatus::MENUNGGU_PICKUP,
            ShipmentStatus::BERHASIL_PICKUP,
        ], true);

        $isAssigned = $shipment->manifestItems()
            ->whereHas('manifest', fn ($q) => $q->where('driver_id', $request->user()->id))
            ->exists();

        if (!$isPickup && !$isAssigned) {
            return $this->errorResponse('Paket ini tidak termasuk dalam manifest Anda.', [], 'FORBIDDEN', 403);
        }

        return $this->successResponse($shipment, 'Paket berhasil ditemukan melalui scan resi');
    }

    public function updateShipmentStatus(Request $request, Shipment $shipment): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:berhasil_pickup,dalam_pengiriman,diterima',
            'note' => 'nullable|string',
        ]);

        $isPickupAction = $validated['status'] === ShipmentStatus::BERHASIL_PICKUP->value;

        $isAssigned = $shipment->manifestItems()
            ->whereHas('manifest', fn ($q) => $q->where('driver_id', $request->user()->id))
            ->exists();

        if (!$isPickupAction && !$isAssigned) {
            return $this->errorResponse('Akses ditolak. Anda tidak berhak memperbarui status paket ini.', [], 'FORBIDDEN', 403);
        }

        $manifestItem = $shipment->manifestItems()
            ->whereHas('manifest', fn ($q) => $q->where('driver_id', $request->user()->id))
            ->first();

        $defaultNote = match ($validated['status']) {
            ShipmentStatus::BERHASIL_PICKUP->value => 'Paket berhasil di-pickup oleh kurir dari pengirim/merchant',
            ShipmentStatus::DITERIMA->value => 'Paket telah diserahkan dan diterima oleh penerima',
            default => 'Status diperbarui oleh kurir via Mobile API',
        };

        $updated = $this->statusService->transition(
            $shipment,
            $validated['status'],
            $request->user(),
            [
                'manifest_id' => $manifestItem?->manifest_id,
                'vehicle_id' => $manifestItem?->manifest?->vehicle_id,
                'note' => $validated['note'] ?? $defaultNote,
                'source' => 'mobile',
            ]
        );

        if ($validated['status'] === ShipmentStatus::BERHASIL_PICKUP->value) {
            // COD Ongkir saat Pickup: otomatis tandai billing lunas diterima kurir tunai
            $billing = $shipment->billing;
            if ($billing && $billing->status !== \App\Enums\BillingStatus::PAID) {
                $driverName = $request->user()->name ?? 'Kurir';
                $billing->update([
                    'status' => \App\Enums\BillingStatus::PAID,
                    'paid_at' => now(),
                    'confirmed_by' => $request->user()->id,
                    'payment_reference' => 'COD-PICKUP-' . str_pad($request->user()->id, 4, '0', STR_PAD_LEFT),
                    'notes' => "Ongkir tunai (COD) sebesar Rp " . number_format($billing->amount, 0, ',', '.') . " diterima langsung oleh {$driverName} saat pickup barang.",
                ]);
            }
        }

        if ($validated['status'] === ShipmentStatus::DITERIMA->value && $manifestItem) {
            $manifestItem->update(['delivered_at' => now()]);

            $manifest = $manifestItem->manifest;
            if ($manifest) {
                $undeliveredCount = $manifest->items()->whereNull('delivered_at')->count();
                if ($undeliveredCount === 0) {
                    $manifest->update(['status' => ManifestStatus::SELESAI]);
                    $manifest->vehicle?->update(['status' => VehicleStatus::TERSEDIA]);
                }
            }
        }

        return $this->successResponse($updated, 'Status paket berhasil diperbarui');
    }

    public function reportFailedDelivery(Request $request, Shipment $shipment): JsonResponse
    {
        $isAssigned = $shipment->manifestItems()
            ->whereHas('manifest', fn ($q) => $q->where('driver_id', $request->user()->id))
            ->exists();

        if (!$isAssigned) {
            return $this->errorResponse('Akses ditolak. Anda tidak berhak melaporkan paket ini.', [], 'FORBIDDEN', 403);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:255',
            'note' => 'nullable|string',
        ]);

        $manifestItem = $shipment->manifestItems()
            ->whereHas('manifest', fn ($q) => $q->where('driver_id', $request->user()->id))
            ->first();

        $updated = $this->statusService->transition(
            $shipment,
            ShipmentStatus::GAGAL_ANTAR,
            $request->user(),
            [
                'manifest_id' => $manifestItem?->manifest_id,
                'vehicle_id' => $manifestItem?->manifest?->vehicle_id,
                'failed_reason' => $validated['reason'],
                'failed_note' => $validated['note'] ?? null,
                'note' => "Gagal Antar: {$validated['reason']}",
                'source' => 'mobile',
            ]
        );

        return $this->successResponse($updated, 'Laporan gagal antar berhasil disimpan');
    }
}
