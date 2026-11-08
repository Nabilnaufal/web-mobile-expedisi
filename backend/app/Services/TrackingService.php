<?php

namespace App\Services;

use App\Models\Shipment;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class TrackingService
{
    public function track(string $trackingNumber): array
    {
        $shipment = Shipment::with([
            'service',
            'originRegion',
            'destinationRegion',
            'statusHistories.user',
            'statusHistories.vehicle',
        ])->where('tracking_number', $trackingNumber)->first();

        if (!$shipment) {
            throw new ModelNotFoundException("Nomor resi {$trackingNumber} tidak ditemukan.");
        }

        $histories = $shipment->statusHistories->map(function ($h) {
            return [
                'status' => $h->new_status->value,
                'status_label' => ucwords(str_replace('_', ' ', $h->new_status->value)),
                'note' => $h->note,
                'source' => $h->source,
                'changed_at' => $h->changed_at?->toIso8601String(),
                'vehicle' => $h->vehicle ? [
                    'code' => $h->vehicle->code,
                    'plate_number' => $h->vehicle->plate_number,
                ] : null,
            ];
        });

        return [
            'tracking_number' => $shipment->tracking_number,
            'current_status' => $shipment->current_status->value,
            'current_status_label' => ucwords(str_replace('_', ' ', $shipment->current_status->value)),
            'item_name' => $shipment->item_name,
            'quantity' => $shipment->quantity,
            'weight' => (float) $shipment->weight,
            'service' => [
                'code' => $shipment->service?->code,
                'name' => $shipment->service?->name,
                'estimated_days' => $shipment->service?->estimated_days,
            ],
            'origin' => $shipment->originRegion?->full_name,
            'destination' => $shipment->destinationRegion?->full_name,
            'destination_zone' => $shipment->destinationRegion?->zone_code,
            'dates' => [
                'requested_at' => $shipment->requested_at?->toIso8601String(),
                'received_at' => $shipment->received_at?->toIso8601String(),
                'scheduled_at' => $shipment->scheduled_at?->toIso8601String(),
                'delivered_at' => $shipment->delivered_at?->toIso8601String(),
            ],
            'failed_delivery' => $shipment->failed_delivery_reason ? [
                'reason' => $shipment->failed_delivery_reason,
                'note' => $shipment->failed_delivery_note,
            ] : null,
            'history' => $histories,
        ];
    }
}
