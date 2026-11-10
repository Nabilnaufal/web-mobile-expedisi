<?php

namespace App\Services;

use App\Enums\ManifestStatus;
use App\Enums\ShipmentStatus;
use App\Enums\VehicleStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\IllegalStatusTransitionException;
use App\Models\Manifest;
use App\Models\ManifestItem;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ManifestService
{
    public function __construct(
        protected ShipmentStatusService $statusService,
        protected RoutePlanningService $routePlanningService
    ) {}

    public function createManifest(array $data, User $staff): Manifest
    {
        return DB::transaction(function () use ($data, $staff) {
            $vehicle = Vehicle::findOrFail($data['vehicle_id']);
            $driver = User::findOrFail($data['driver_id']);

            if (!$driver->isDriver() || !$driver->is_active) {
                throw new InvalidArgumentException("User yang dipilih bukan driver aktif.");
            }

            $manifestNumber = $this->generateManifestNumber();

            $manifest = Manifest::create([
                'manifest_number' => $manifestNumber,
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver->id,
                'destination_zone' => $data['destination_zone'],
                'planned_departure_at' => $data['planned_departure_at'] ?? null,
                'status' => ManifestStatus::DRAFT,
                'priority_algorithm' => $data['priority_algorithm'] ?? 'greedy',
                'optimization_summary' => $data['optimization_summary'] ?? null,
            ]);

            // If shipment IDs provided, attach them
            if (!empty($data['shipment_ids'])) {
                foreach ($data['shipment_ids'] as $index => $shipmentId) {
                    $shipment = Shipment::findOrFail($shipmentId);
                    $this->addItem($manifest, $shipment, $staff, $index + 1);
                }
            }

            return $manifest->fresh(['vehicle', 'driver', 'items.shipment']);
        });
    }

    public function addItem(Manifest $manifest, Shipment $shipment, User $actor, ?int $priorityOrder = null): ManifestItem
    {
        return DB::transaction(function () use ($manifest, $shipment, $actor, $priorityOrder) {
            $manifestStatus = $manifest->status?->value ?? $manifest->status;
            if (!in_array($manifestStatus, [ManifestStatus::DRAFT->value, ManifestStatus::SIAP_BERANGKAT->value, 'draft', 'siap_berangkat'])) {
                throw new InvalidArgumentException(
                    "Tidak dapat menambahkan paket ke manifest berstatus '{$manifestStatus}'. Hanya manifest 'draft' atau 'siap_berangkat' yang dapat menerima muatan."
                );
            }

            $vehicle = $manifest->vehicle;
            $shipment->loadMissing('destinationRegion');

            if (!$this->routePlanningService->manifestCanAcceptRegion($manifest->destination_zone, $shipment->destinationRegion)) {
                throw new InvalidArgumentException(
                    "Paket {$shipment->tracking_number} berada di koridor {$this->routePlanningService->corridor($shipment->destinationRegion)} dan tidak boleh dicampur ke rute {$manifest->destination_zone}."
                );
            }

            $newWeight = (float) $manifest->total_weight + (float) $shipment->weight;

            if ($newWeight > (float) $vehicle->max_weight) {
                throw new InvalidArgumentException(
                    "Kapasitas truk {$vehicle->code} terlampaui. Maksimal: {$vehicle->max_weight} kg, diperlukan: {$newWeight} kg."
                );
            }

            // Transition status to dijadwalkan if currently dalam_persiapan
            if ($shipment->current_status === ShipmentStatus::DALAM_PERSIAPAN) {
                $this->statusService->transition(
                    $shipment,
                    ShipmentStatus::DIJADWALKAN,
                    $actor,
                    [
                        'manifest_id' => $manifest->id,
                        'vehicle_id' => $manifest->vehicle_id,
                        'note' => "Paket dialokasikan ke manifest {$manifest->manifest_number}",
                        'source' => 'web',
                    ]
                );
            }

            $order = $priorityOrder ?: ($manifest->items()->count() + 1);

            $item = ManifestItem::create([
                'manifest_id' => $manifest->id,
                'shipment_id' => $shipment->id,
                'priority_order' => $order,
                'weight' => $shipment->weight,
                'volume' => $shipment->volume_weight,
                'verification_status' => VerificationStatus::UNVERIFIED,
            ]);

            $this->recalculateManifestTotals($manifest);

            return $item;
        });
    }

    public function removeItem(Manifest $manifest, ManifestItem $item, User $actor): void
    {
        DB::transaction(function () use ($manifest, $item, $actor) {
            $shipment = $item->shipment;

            // Revert shipment status back to dalam_persiapan if scheduled
            if ($shipment->current_status === ShipmentStatus::DIJADWALKAN) {
                $this->statusService->transition(
                    $shipment,
                    ShipmentStatus::DALAM_PERSIAPAN,
                    $actor,
                    [
                        'note' => "Paket dikeluarkan dari manifest {$manifest->manifest_number}",
                        'source' => 'web',
                    ]
                );
            }

            $item->delete();
            $this->recalculateManifestTotals($manifest);
        });
    }

    public function verifyItem(Manifest $manifest, ManifestItem $item, bool $isVerified = true, ?string $note = null): ManifestItem
    {
        $item->update([
            'verification_status' => $isVerified ? VerificationStatus::VERIFIED : VerificationStatus::REJECTED,
            'note' => $note,
        ]);

        return $item;
    }

    public function loadItem(Manifest $manifest, ManifestItem $item): ManifestItem
    {
        $item->update([
            'loaded_at' => Carbon::now(),
            'verification_status' => VerificationStatus::VERIFIED,
        ]);

        return $item;
    }

    public function markReadyForDeparture(Manifest $manifest, User $staff): Manifest
    {
        return DB::transaction(function () use ($manifest, $staff) {
            // Check if any items are unverified
            $unverifiedCount = $manifest->items()
                ->where('verification_status', VerificationStatus::UNVERIFIED->value)
                ->count();

            if ($unverifiedCount > 0) {
                throw new InvalidArgumentException("Terdapat {$unverifiedCount} paket yang belum diverifikasi di manifest ini.");
            }

            $requiresFullLoad = data_get($manifest->optimization_summary, 'require_full_load', false)
                || $manifest->priority_algorithm === 'greedy_route';
            $isFullLoad = $this->isFullLoad($manifest);

            if ($requiresFullLoad && (!$isFullLoad || $manifest->package_count < (int) config('logistics.dispatch.min_packages', 2))) {
                throw new InvalidArgumentException(
                    "Manifest {$manifest->manifest_number} belum full load. Truk baru boleh berangkat setelah muatan mencapai batas kapasitas dan minimal "
                    . config('logistics.dispatch.min_packages', 2) . ' paket.'
                );
            }

            $manifest->update([
                'status' => ManifestStatus::SIAP_BERANGKAT,
            ]);

            // Update vehicle status
            $manifest->vehicle->update([
                'status' => VehicleStatus::TERSEDIA,
                'current_driver_id' => $manifest->driver_id,
            ]);

            return $manifest->fresh();
        });
    }

    public function recalculateManifestTotals(Manifest $manifest): void
    {
        $totals = ManifestItem::where('manifest_id', $manifest->id)
            ->selectRaw('COUNT(*) as cnt, SUM(weight) as total_w, SUM(volume) as total_v')
            ->first();

        $manifest->update([
            'package_count' => (int) ($totals->cnt ?? 0),
            'total_weight' => (float) ($totals->total_w ?? 0.0),
            'total_volume' => (float) ($totals->total_v ?? 0.0),
        ]);
    }

    public function isFullLoad(Manifest $manifest): bool
    {
        $vehicle = $manifest->vehicle;
        $weightFull = (float) $vehicle->max_weight > 0
            && (float) $manifest->total_weight >= (float) $vehicle->max_weight;
        $volumeFull = (float) $vehicle->max_volume > 0
            && (float) $manifest->total_volume >= (float) $vehicle->max_volume;

        return $weightFull || $volumeFull;
    }

    public function generateManifestNumber(): string
    {
        do {
            $number = 'MNF-' . date('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Manifest::where('manifest_number', $number)->exists());

        return $number;
    }
}
