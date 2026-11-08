<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;

class GreedySchedulingService
{
    public function __construct(
        protected PriorityScoringService $priorityScoringService,
        protected RoutePlanningService $routePlanningService,
        protected ManifestService $manifestService
    ) {}

    /**
     * Group packages by route corridor, then apply best-fit greedy within each corridor.
     * A vehicle is locked to one corridor for the entire optimization run, so packages
     * travelling in opposite directions can never share a truck.
     */
    public function optimize(?string $zone = null, bool $commit = false, ?User $actor = null): array
    {
        $this->priorityScoringService->recalculateForQueue();

        $shipmentsQuery = Shipment::with(['destinationRegion', 'originRegion', 'service'])
            ->where('current_status', ShipmentStatus::DALAM_PERSIAPAN->value);

        if ($zone) {
            $shipmentsQuery->where(function ($query) use ($zone) {
                $query->whereHas('destinationRegion', fn ($region) => $region
                    ->where('zone_code', $zone)
                    ->orWhere('route_corridor', $zone));
            });
        }

        $shipments = $shipmentsQuery->orderByDesc('priority_score')->get()
            ->filter(fn (Shipment $shipment) => $this->routePlanningService->isActiveOrigin($shipment->originRegion));

        $vehicles = Vehicle::query()
            ->where('status', VehicleStatus::TERSEDIA->value)
            ->whereDoesntHave('manifests', fn ($query) => $query->whereIn('status', ['draft', 'siap_berangkat', 'dalam_perjalanan']))
            ->orderByDesc('max_weight')
            ->get();

        $groups = $shipments->groupBy(fn (Shipment $shipment) => $this->routePlanningService->corridor($shipment->destinationRegion));
        $allocations = [];
        $allocatedList = [];
        $unallocatedList = [];
        $lockedVehicleRoutes = [];

        foreach ($groups as $route => $routeShipments) {
            $routeTrackers = [];
            $routeShipments = $routeShipments->sort(function (Shipment $a, Shipment $b) {
                $priority = (float) $b->priority_score <=> (float) $a->priority_score;
                if ($priority !== 0) {
                    return $priority;
                }

                return $this->routePlanningService->stopOrder($a->destinationRegion)
                    <=> $this->routePlanningService->stopOrder($b->destinationRegion);
            });

            foreach ($routeShipments as $shipment) {
                $weight = (float) $shipment->weight;
                $volume = (float) ($shipment->volume_weight ?: 0.01);
                $destinationZone = $this->routePlanningService->destinationCode($shipment->destinationRegion);
                $candidates = [];

                foreach ($vehicles as $vehicle) {
                    if (isset($lockedVehicleRoutes[$vehicle->id]) && $lockedVehicleRoutes[$vehicle->id] !== $route) {
                        continue;
                    }

                    if (!$this->routePlanningService->vehicleCanServe($vehicle, $shipment->destinationRegion)) {
                        continue;
                    }

                    $tracker = $routeTrackers[$vehicle->id] ?? $this->newTracker($vehicle, $route);
                    if ($tracker['remaining_weight'] >= $weight && $tracker['remaining_volume'] >= $volume) {
                        $candidates[] = $vehicle->id;
                    }
                }

                if (!$candidates) {
                    $unallocatedList[] = [
                        'shipment_id' => $shipment->id,
                        'tracking_number' => $shipment->tracking_number,
                        'destination_zone' => $destinationZone,
                        'route_corridor' => $route,
                        'weight' => $weight,
                        'volume' => $volume,
                        'priority_score' => (float) $shipment->priority_score,
                        'status' => 'menunggu_penjadwalan',
                        'reason' => 'Tidak ada truk yang kapasitasnya cukup dan kompatibel dengan koridor tujuan.',
                    ];
                    continue;
                }

                // Best-fit: select the smallest remaining truck that can still accept the parcel.
                $bestVehicleId = collect($candidates)->sortBy(fn (int $vehicleId) => $routeTrackers[$vehicleId]['remaining_weight'] ?? $vehicles->find($vehicleId)->max_weight)->first();
                $vehicle = $vehicles->find($bestVehicleId);
                $tracker = $routeTrackers[$bestVehicleId] ?? $this->newTracker($vehicle, $route);
                $tracker['remaining_weight'] -= $weight;
                $tracker['remaining_volume'] -= $volume;
                $tracker['total_weight_loaded'] += $weight;
                $tracker['total_volume_loaded'] += $volume;
                $tracker['package_count']++;
                $tracker['stops'][$destinationZone] = [
                    'zone' => $destinationZone,
                    'sequence' => $this->routePlanningService->stopOrder($shipment->destinationRegion),
                ];
                $tracker['allocated_shipments'][] = [
                    'shipment_id' => $shipment->id,
                    'tracking_number' => $shipment->tracking_number,
                    'destination_zone' => $destinationZone,
                    'route_corridor' => $route,
                    'weight' => $weight,
                    'volume' => $volume,
                    'priority_score' => (float) $shipment->priority_score,
                    'priority_order' => $tracker['package_count'],
                    'reason' => "Best-Fit Greedy · koridor {$route} · prioritas {$shipment->priority_score}",
                ];
                $routeTrackers[$bestVehicleId] = $tracker;
                $lockedVehicleRoutes[$bestVehicleId] = $route;
                $lastItemKey = array_key_last($tracker['allocated_shipments']);
                $allocatedList[] = $tracker['allocated_shipments'][$lastItemKey];
            }

            foreach ($routeTrackers as $tracker) {
                $allocations[] = $this->recommendation($tracker);
            }
        }

        $createdManifests = [];
        $blockedManifests = [];
        if ($commit && $actor) {
            [$createdManifests, $blockedManifests] = $this->commitEligibleManifests($allocations, $actor);
        }

        return [
            'optimized_at' => Carbon::now()->toIso8601String(),
            'hub' => $this->routePlanningService->hub(),
            'route_rule' => 'Paket hanya digabungkan jika koridor perjalanannya sama.',
            'full_load_rule' => config('logistics.dispatch.require_full_load', true)
                ? 'Truk route-optimized belum boleh berangkat sebelum full load.'
                : 'Full load tidak diwajibkan.',
            'total_shipments_evaluated' => $shipments->count(),
            'total_allocated' => count($allocatedList),
            'total_unallocated' => count($unallocatedList),
            'truk_digunakan' => array_map(fn (array $item) => [
                'vehicle_id' => $item['vehicle_id'],
                'code' => $item['vehicle_code'],
                'plate_number' => $item['plate_number'],
                'route_corridor' => $item['route_corridor'],
                'muatan_terisi_kg' => $item['total_weight'],
                'sisa_kapasitas_kg' => $item['remaining_weight'],
                'sisa_kapasitas_volume' => $item['remaining_volume'],
                'jumlah_paket' => $item['package_count'],
                'full_load' => $item['full_load'],
                'boleh_berangkat' => $item['departure_eligible'],
            ], $allocations),
            'daftar_paket_teralokasi' => $allocatedList,
            'daftar_paket_belum_teralokasi' => $unallocatedList,
            'rekomendasi_manifest' => $allocations,
            'created_manifests' => $createdManifests,
            'blocked_manifests' => $blockedManifests,
        ];
    }

    private function newTracker(Vehicle $vehicle, string $route): array
    {
        return [
            'vehicle_id' => $vehicle->id,
            'code' => $vehicle->code,
            'plate_number' => $vehicle->plate_number,
            'vehicle_type' => $vehicle->vehicle_type,
            'route_corridor' => $route,
            'max_weight' => (float) $vehicle->max_weight,
            'remaining_weight' => (float) $vehicle->max_weight,
            'max_volume' => (float) ($vehicle->max_volume ?: 999999),
            'remaining_volume' => (float) ($vehicle->max_volume ?: 999999),
            'total_weight_loaded' => 0.0,
            'total_volume_loaded' => 0.0,
            'package_count' => 0,
            'allocated_shipments' => [],
            'stops' => [],
        ];
    }

    private function recommendation(array $tracker): array
    {
        $destinationZones = collect($tracker['stops'])->sortBy('sequence')->pluck('zone')->values()->all();
        $weightRatio = $tracker['max_weight'] > 0 ? $tracker['total_weight_loaded'] / $tracker['max_weight'] : 0;
        $volumeRatio = $tracker['max_volume'] > 0 && $tracker['max_volume'] < 999999
            ? $tracker['total_volume_loaded'] / $tracker['max_volume']
            : 0;
        $fullLoad = $weightRatio >= 1 || $volumeRatio >= 1;
        $minPackages = (int) config('logistics.dispatch.min_packages', 2);
        $eligible = !config('logistics.dispatch.require_full_load', true) || ($fullLoad && $tracker['package_count'] >= $minPackages);

        return [
            'vehicle_id' => $tracker['vehicle_id'],
            'vehicle_code' => $tracker['code'],
            'plate_number' => $tracker['plate_number'],
            'route_corridor' => $tracker['route_corridor'],
            'destination_zone' => $destinationZones[0] ?? 'UNASSIGNED',
            'destination_zones' => $destinationZones,
            'package_count' => $tracker['package_count'],
            'total_weight' => round($tracker['total_weight_loaded'], 2),
            'total_volume' => round($tracker['total_volume_loaded'], 2),
            'remaining_weight' => round($tracker['remaining_weight'], 2),
            'remaining_volume' => round($tracker['remaining_volume'], 2),
            'load_factor' => round(max($weightRatio, $volumeRatio) * 100, 2),
            'full_load' => $fullLoad,
            'departure_eligible' => $eligible,
            'departure_block_reason' => $eligible ? null : "Menunggu full load dan minimal {$minPackages} paket.",
            'shipment_ids' => array_column($tracker['allocated_shipments'], 'shipment_id'),
            'items' => $tracker['allocated_shipments'],
        ];
    }

    private function commitEligibleManifests(array $recommendations, User $actor): array
    {
        $drivers = User::query()
            ->where('role', UserRole::DRIVER->value)
            ->where('is_active', true)
            ->whereDoesntHave('manifests', fn ($query) => $query->whereIn('status', ['draft', 'siap_berangkat', 'dalam_perjalanan']))
            ->orderBy('id')
            ->get();
        $created = [];
        $blocked = [];

        foreach ($recommendations as $recommendation) {
            if (!$recommendation['departure_eligible']) {
                $blocked[] = [
                    'vehicle_id' => $recommendation['vehicle_id'],
                    'vehicle_code' => $recommendation['vehicle_code'],
                    'route_corridor' => $recommendation['route_corridor'],
                    'reason' => $recommendation['departure_block_reason'],
                ];
                continue;
            }

            $driver = $drivers->shift();
            if (!$driver) {
                $blocked[] = [
                    'vehicle_id' => $recommendation['vehicle_id'],
                    'vehicle_code' => $recommendation['vehicle_code'],
                    'route_corridor' => $recommendation['route_corridor'],
                    'reason' => 'Tidak ada driver aktif yang belum memiliki penugasan.',
                ];
                continue;
            }

            $manifest = $this->manifestService->createManifest([
                'vehicle_id' => $recommendation['vehicle_id'],
                'driver_id' => $driver->id,
                'destination_zone' => $recommendation['route_corridor'],
                'priority_algorithm' => 'greedy_route',
                'optimization_summary' => [
                    'hub' => $this->routePlanningService->hub(),
                    'route_corridor' => $recommendation['route_corridor'],
                    'require_full_load' => true,
                    'destination_zones' => $recommendation['destination_zones'],
                    'load_factor' => $recommendation['load_factor'],
                ],
                'shipment_ids' => $recommendation['shipment_ids'],
            ], $actor);
            $created[] = $manifest->load(['vehicle', 'driver', 'items.shipment']);
        }

        return [$created, $blocked];
    }
}
