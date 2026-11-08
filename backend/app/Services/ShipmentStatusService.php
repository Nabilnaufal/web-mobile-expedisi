<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Exceptions\IllegalStatusTransitionException;
use App\Models\Shipment;
use App\Models\ShipmentStatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ShipmentStatusService
{
    /**
     * Transition a shipment to a new status safely with validation and audit trail.
     *
     * @param Shipment $shipment
     * @param ShipmentStatus|string $targetStatus
     * @param User|int|null $actor
     * @param array{
     *     manifest_id?: int|null,
     *     vehicle_id?: int|null,
     *     note?: string|null,
     *     source?: string,
     *     metadata?: array|null,
     *     failed_reason?: string|null,
     *     failed_note?: string|null,
     * } $context
     * @return Shipment
     * @throws IllegalStatusTransitionException
     */
    public function transition(
        Shipment $shipment,
        ShipmentStatus|string $targetStatus,
        User|int|null $actor = null,
        array $context = []
    ): Shipment {
        $newStatus = is_string($targetStatus) ? ShipmentStatus::from($targetStatus) : $targetStatus;
        $currentStatus = $shipment->current_status instanceof ShipmentStatus
            ? $shipment->current_status
            : ShipmentStatus::from($shipment->current_status);

        // Validate transition
        if (!$currentStatus->canTransitionTo($newStatus)) {
            throw new IllegalStatusTransitionException(
                "Transisi status dari '{$currentStatus->value}' ke '{$newStatus->value}' tidak diizinkan."
            );
        }

        $userId = $actor instanceof User ? $actor->id : $actor;
        $now = Carbon::now();

        return DB::transaction(function () use ($shipment, $currentStatus, $newStatus, $userId, $now, $context) {
            $updateData = [
                'current_status' => $newStatus,
            ];

            if ($newStatus === ShipmentStatus::DITERIMA_DI_GUDANG && !$shipment->received_at) {
                $updateData['received_at'] = $now;
            } elseif ($newStatus === ShipmentStatus::DIJADWALKAN) {
                $updateData['scheduled_at'] = $now;
            } elseif ($newStatus === ShipmentStatus::DITERIMA) {
                $updateData['delivered_at'] = $now;
            } elseif ($newStatus === ShipmentStatus::GAGAL_ANTAR) {
                $updateData['failed_delivery_reason'] = $context['failed_reason'] ?? 'Gagal antar';
                $updateData['failed_delivery_note'] = $context['failed_note'] ?? ($context['note'] ?? null);
            }

            $shipment->update($updateData);

            ShipmentStatusHistory::create([
                'shipment_id' => $shipment->id,
                'user_id' => $userId,
                'manifest_id' => $context['manifest_id'] ?? null,
                'vehicle_id' => $context['vehicle_id'] ?? null,
                'old_status' => $currentStatus,
                'new_status' => $newStatus,
                'note' => $context['note'] ?? ($context['failed_note'] ?? null),
                'source' => $context['source'] ?? 'system',
                'metadata' => $context['metadata'] ?? null,
                'changed_at' => $now,
            ]);

            return $shipment->fresh();
        });
    }
}
