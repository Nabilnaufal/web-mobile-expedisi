<?php

namespace App\Services;

use App\Enums\BillingStatus;
use App\Enums\ShipmentStatus;
use App\Models\Billing;
use App\Models\Shipment;
use App\Models\ShipmentStatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShipmentService
{
    public function __construct(
        protected PriorityScoringService $priorityScoringService,
        protected TariffCalculationService $tariffCalculationService
    ) {}

    /**
     * Create a new shipment along with its billing and initial tracking history.
     */
    public function createShipment(array $data, User $supplier): Shipment
    {
        return DB::transaction(function () use ($data, $supplier) {
            $now = Carbon::now();
            $trackingNumber = $this->generateTrackingNumber();

            // Calculate volume weight
            $length = isset($data['length']) ? (float) $data['length'] : null;
            $width = isset($data['width']) ? (float) $data['width'] : null;
            $height = isset($data['height']) ? (float) $data['height'] : null;
            $volumeWeight = null;
            if ($length && $width && $height) {
                $volumeWeight = round(($length * $width * $height) / 4000, 2);
            }

            // Calculate or fetch tariff
            $shippingCost = (float) ($data['shipping_cost'] ?? 0);
            $tariffSource = $data['tariff_source'] ?? 'internal';

            if ($shippingCost <= 0) {
                $quote = $this->tariffCalculationService->calculateQuote([
                    'origin_region_id' => $data['origin_region_id'],
                    'destination_region_id' => $data['destination_region_id'],
                    'service_id' => $data['service_id'],
                    'weight' => $data['weight'],
                    'length' => $length,
                    'width' => $width,
                    'height' => $height,
                ], $supplier->id);

                $shippingCost = (float) $quote->final_amount;
                $tariffSource = $quote->provider_source;
            }

            $shipment = Shipment::create([
                'tracking_number' => $trackingNumber,
                'supplier_id' => $supplier->id,
                'sender_name' => $data['sender_name'] ?? $supplier->name,
                'sender_phone' => $data['sender_phone'] ?? $supplier->phone,
                'customer_id' => $data['customer_id'] ?? null,
                'service_id' => $data['service_id'],
                'origin_region_id' => $data['origin_region_id'],
                'destination_region_id' => $data['destination_region_id'],
                'pickup_address' => $data['pickup_address'] ?? null,
                'pickup_latitude' => $data['pickup_latitude'] ?? null,
                'pickup_longitude' => $data['pickup_longitude'] ?? null,
                'pickup_distance_km' => $data['pickup_distance_km'] ?? null,
                'delivery_address' => $data['delivery_address'] ?? null,
                'delivery_latitude' => $data['delivery_latitude'] ?? null,
                'delivery_longitude' => $data['delivery_longitude'] ?? null,
                'recipient_name' => $data['recipient_name'] ?? null,
                'recipient_phone' => $data['recipient_phone'] ?? null,
                'item_name' => $data['item_name'],
                'quantity' => $data['quantity'] ?? 1,
                'weight' => $data['weight'],
                'length' => $length,
                'width' => $width,
                'height' => $height,
                'volume_weight' => $volumeWeight,
                'shipping_cost' => $shippingCost,
                'tariff_source' => $tariffSource,
                'current_status' => ShipmentStatus::MENUNGGU_PICKUP,
                'requested_at' => $now,
            ]);

            // Initial status history
            ShipmentStatusHistory::create([
                'shipment_id' => $shipment->id,
                'user_id' => $supplier->id,
                'old_status' => null,
                'new_status' => ShipmentStatus::MENUNGGU_PICKUP,
                'note' => 'Permintaan pengiriman berhasil dibuat oleh pengirim',
                'source' => 'web',
                'changed_at' => $now,
            ]);

            // Create billing
            Billing::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'shipment_id' => $shipment->id,
                'supplier_id' => $supplier->id,
                'amount' => $shippingCost,
                'status' => BillingStatus::UNPAID,
                'due_at' => $now->copy()->addDays(7),
                'notes' => "Tagihan pengiriman resi {$shipment->tracking_number}",
            ]);

            // Calculate priority score
            $this->priorityScoringService->calculate($shipment);

            return $shipment->fresh(['service', 'originRegion', 'destinationRegion', 'billing']);
        });
    }

    public function generateTrackingNumber(): string
    {
        do {
            $number = 'AB-' . date('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Shipment::where('tracking_number', $number)->exists());

        return $number;
    }

    public function generateInvoiceNumber(): string
    {
        do {
            $number = 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Billing::where('invoice_number', $number)->exists());

        return $number;
    }
}
