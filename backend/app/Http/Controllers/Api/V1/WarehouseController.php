<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ManifestStatus;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Enums\VerificationStatus;
use App\Models\Manifest;
use App\Models\ManifestItem;
use App\Models\Shipment;
use App\Models\ShipmentStatusHistory;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\GreedySchedulingService;
use App\Services\ManifestService;
use App\Services\PriorityScoringService;
use App\Services\RoutePlanningService;
use App\Services\ShipmentStatusService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WarehouseController extends BaseApiController
{
    public function __construct(
        protected ShipmentStatusService $statusService,
        protected ManifestService $manifestService,
        protected GreedySchedulingService $schedulingService,
        protected PriorityScoringService $priorityScoringService,
        protected RoutePlanningService $routePlanningService
    ) {}

    public function resources(): JsonResponse
    {
        return $this->successResponse([
            'vehicles' => Vehicle::query()
                ->with('currentDriver')
                ->where('status', VehicleStatus::TERSEDIA->value)
                ->whereDoesntHave('manifests', fn ($query) => $query->whereIn('status', ['draft', 'siap_berangkat', 'dalam_perjalanan']))
                ->orderBy('code')
                ->get(['id', 'code', 'plate_number', 'vehicle_type', 'max_weight', 'max_volume', 'service_zone', 'status', 'current_driver_id']),
            'all_vehicles' => Vehicle::query()
                ->with('currentDriver')
                ->orderBy('code')
                ->get(),
            'drivers' => User::query()
                ->where('role', UserRole::DRIVER->value)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'phone']),
        ], 'Daftar armada dan driver aktif berhasil dimuat');
    }

    public function createVehicle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|unique:vehicles,code|max:50',
            'plate_number' => 'required|string|unique:vehicles,plate_number|max:50',
            'vehicle_type' => 'required|string|max:50',
            'max_weight' => 'required|numeric|min:1',
            'max_volume' => 'nullable|numeric|min:0.1',
            'service_zone' => 'nullable|string|max:50',
            'current_driver_id' => 'required|exists:users,id',
        ]);

        // Pastikan driver yang dipilih adalah role driver
        $driver = User::where('id', $validated['current_driver_id'])
            ->where('role', UserRole::DRIVER->value)
            ->first();

        if (!$driver) {
            return $this->errorResponse('User yang dipilih bukan akun driver.', [], 'INVALID_DRIVER', 422);
        }

        $vehicle = Vehicle::create([
            'code' => strtoupper($validated['code']),
            'plate_number' => strtoupper($validated['plate_number']),
            'vehicle_type' => $validated['vehicle_type'],
            'max_weight' => $validated['max_weight'],
            'max_volume' => $validated['max_volume'] ?? 5.0,
            'service_zone' => !empty($validated['service_zone']) ? $validated['service_zone'] : null,
            'current_driver_id' => $driver->id,
            'status' => VehicleStatus::TERSEDIA->value,
        ]);

        return $this->successResponse($vehicle->load('currentDriver'), 'Armada berhasil ditambahkan dan ditautkan ke driver.', 201);
    }

    public function incomingShipments(Request $request): JsonResponse
    {
        $shipments = Shipment::with(['service', 'originRegion', 'destinationRegion', 'supplier'])
            ->whereIn('current_status', [
                ShipmentStatus::MENUNGGU_PICKUP->value,
                ShipmentStatus::BERHASIL_PICKUP->value,
                ShipmentStatus::DITERIMA_DI_GUDANG->value,
            ])
            ->orderBy('requested_at', 'asc')
            ->paginate($request->query('per_page', 20));

        return $this->successResponse($shipments->items(), 'Daftar paket masuk berhasil dimuat', 200, [
            'total' => $shipments->total(),
            'current_page' => $shipments->currentPage(),
        ]);
    }

    public function lookupShipment(Request $request, string $trackingNumber): JsonResponse
    {
        $cleanResi = strtoupper(trim($trackingNumber));
        $shipment = Shipment::with([
            'service',
            'originRegion',
            'destinationRegion',
            'supplier',
            'manifestItems.manifest.vehicle',
            'manifestItems.manifest.driver',
        ])
        ->where('tracking_number', $cleanResi)
        ->first();

        if (!$shipment) {
            return $this->errorResponse("Nomor resi '{$cleanResi}' tidak ditemukan di sistem.", [], 'NOT_FOUND', 404);
        }

        $activeManifestItem = $shipment->manifestItems
            ->first(function ($item) {
                $status = $item->manifest?->status?->value ?? $item->manifest?->status;
                return in_array($status, ['draft', 'siap_berangkat', 'dalam_perjalanan']);
            });

        return $this->successResponse([
            'shipment' => $shipment,
            'manifest_item' => $activeManifestItem,
            'manifest' => $activeManifestItem?->manifest,
            'is_loaded' => !empty($activeManifestItem?->loaded_at),
        ], 'Data paket berhasil ditemukan');
    }

    public function scanAction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tracking_number' => 'required|string',
            'action' => 'nullable|string|in:auto,receive,sort,prepare,load_truck',
            'note' => 'nullable|string',
        ]);

        $cleanResi = strtoupper(trim($validated['tracking_number']));
        $shipment = Shipment::with([
            'service',
            'originRegion',
            'destinationRegion',
            'manifestItems.manifest.vehicle',
            'manifestItems.manifest.driver',
        ])
        ->where('tracking_number', $cleanResi)
        ->first();

        if (!$shipment) {
            return $this->errorResponse("Nomor resi '{$cleanResi}' tidak ditemukan.", [], 'NOT_FOUND', 404);
        }

        $user = $request->user();
        $action = $validated['action'] ?? 'auto';
        $note = $validated['note'] ?? null;

        // Auto mode: warehouse staff scanning follows the business flow:
        // 1st scan (from menunggu_pickup / berhasil_pickup) -> diterima_di_gudang
        // 2nd scan (from diterima_di_gudang / dalam_sortir / dalam_persiapan / dijadwalkan) -> dalam_pengiriman (dimuat & diberangkatkan)
        if ($action === 'auto') {
            $curr = $shipment->current_status;
            if ($curr === ShipmentStatus::MENUNGGU_PICKUP || $curr === ShipmentStatus::BERHASIL_PICKUP) {
                $action = 'receive';
            } elseif (in_array($curr, [
                ShipmentStatus::DITERIMA_DI_GUDANG,
                ShipmentStatus::DALAM_SORTIR,
                ShipmentStatus::DALAM_PERSIAPAN,
                ShipmentStatus::DIJADWALKAN,
            ])) {
                $action = 'load_truck';
            } elseif ($curr === ShipmentStatus::DALAM_PENGIRIMAN) {
                return $this->successResponse($shipment, "Paket {$cleanResi} saat ini sudah berada di dalam truk pengiriman (dalam_pengiriman).");
            } elseif ($curr === ShipmentStatus::DITERIMA) {
                return $this->successResponse($shipment, "Paket {$cleanResi} sudah selesai diantar dan telah diterima pelanggan.");
            } else {
                return $this->errorResponse("Status paket '{$curr->value}' tidak dapat diproses lebih lanjut.", [], 'INVALID_STATUS', 422);
            }
        }

        if ($action === 'receive') {
            if ($shipment->current_status === ShipmentStatus::MENUNGGU_PICKUP || $shipment->current_status === ShipmentStatus::BERHASIL_PICKUP) {
                $updated = $this->statusService->transition(
                    $shipment,
                    ShipmentStatus::DITERIMA_DI_GUDANG,
                    $user,
                    ['note' => $note ?? 'Paket fisik telah tiba & diterima di gudang via scan barcode', 'source' => 'web_scan']
                );
                return $this->successResponse($updated, "Paket {$cleanResi} berhasil di-scan: Paket tiba & diterima di Gudang.");
            } elseif ($shipment->current_status === ShipmentStatus::DITERIMA_DI_GUDANG) {
                return $this->successResponse($shipment, "Paket {$cleanResi} sudah berada di gudang sebelumnya.");
            } else {
                return $this->successResponse($shipment, "Paket {$cleanResi} saat ini berstatus '{$shipment->current_status->value}'.");
            }
        }

        if ($action === 'sort') {
            if ($shipment->current_status === ShipmentStatus::MENUNGGU_PICKUP || $shipment->current_status === ShipmentStatus::BERHASIL_PICKUP) {
                $this->statusService->transition(
                    $shipment,
                    ShipmentStatus::DITERIMA_DI_GUDANG,
                    $user,
                    ['note' => 'Auto-receive sebelum sortir via scan', 'source' => 'web_scan']
                );
            }
            if ($shipment->fresh()->current_status === ShipmentStatus::DITERIMA_DI_GUDANG) {
                $updated = $this->statusService->transition(
                    $shipment->fresh(),
                    ShipmentStatus::DALAM_SORTIR,
                    $user,
                    ['note' => $note ?? 'Paket masuk ke proses sortir via scan', 'source' => 'web_scan']
                );
                return $this->successResponse($updated, "Paket {$cleanResi} berhasil dipindahkan ke proses sortir.");
            }
            return $this->successResponse($shipment, "Paket {$cleanResi} saat ini berstatus '{$shipment->fresh()->current_status->value}'.");
        }

        if ($action === 'prepare') {
            $curr = $shipment->current_status;
            if ($curr === ShipmentStatus::MENUNGGU_PICKUP || $curr === ShipmentStatus::BERHASIL_PICKUP) {
                $this->statusService->transition($shipment, ShipmentStatus::DITERIMA_DI_GUDANG, $user, ['note' => 'Auto-receive via scan', 'source' => 'web_scan']);
                $curr = ShipmentStatus::DITERIMA_DI_GUDANG;
            }
            if ($curr === ShipmentStatus::DITERIMA_DI_GUDANG) {
                $this->statusService->transition($shipment->fresh(), ShipmentStatus::DALAM_SORTIR, $user, ['note' => 'Auto-sort via scan', 'source' => 'web_scan']);
                $curr = ShipmentStatus::DALAM_SORTIR;
            }
            if ($curr === ShipmentStatus::DALAM_SORTIR) {
                $updated = $this->statusService->transition(
                    $shipment->fresh(),
                    ShipmentStatus::DALAM_PERSIAPAN,
                    $user,
                    ['note' => $note ?? 'Paket siap dijadwalkan via scan', 'source' => 'web_scan']
                );
                $this->priorityScoringService->calculate($updated);
                $this->schedulingService->optimize(null, true, $user);
                return $this->successResponse($updated, "Paket {$cleanResi} berhasil disiapkan untuk alokasi kendaraan.");
            }
            return $this->successResponse($shipment, "Paket {$cleanResi} saat ini berstatus '{$shipment->fresh()->current_status->value}'.");
        }

        if ($action === 'load_truck') {
            $curr = $shipment->current_status;

            if ($curr === ShipmentStatus::DALAM_PENGIRIMAN) {
                return $this->errorResponse("Paket {$cleanResi} saat ini sudah berstatus 'Dalam Pengiriman' bersama armada dan tidak dapat dimuat ulang ke truk.", [], 'ALREADY_IN_TRANSIT', 422);
            }
            if ($curr === ShipmentStatus::DITERIMA) {
                return $this->errorResponse("Paket {$cleanResi} sudah sampai dan diterima di alamat penerima.", [], 'ALREADY_DELIVERED', 422);
            }

            if ($curr === ShipmentStatus::MENUNGGU_PICKUP || $curr === ShipmentStatus::BERHASIL_PICKUP) {
                $this->statusService->transition($shipment, ShipmentStatus::DITERIMA_DI_GUDANG, $user, ['note' => 'Auto-receive sebelum muat truk', 'source' => 'web_scan']);
                $curr = ShipmentStatus::DITERIMA_DI_GUDANG;
            }

            // Move to dijadwalkan (dimuat ke truk di gudang, menunggu konfirmasi penugasan & keberangkatan armada)
            if ($shipment->current_status !== ShipmentStatus::DIJADWALKAN && $shipment->current_status !== ShipmentStatus::DALAM_PENGIRIMAN) {
                $updated = $this->statusService->transition(
                    $shipment->fresh(),
                    ShipmentStatus::DIJADWALKAN,
                    $user,
                    ['note' => $note ?? 'Paket dimuat ke truk armada di gudang via scan resi', 'source' => 'web_scan']
                );
            } else {
                $updated = $shipment->fresh();
            }

            // Also attach/load to manifest if item exists or draft manifest exists (hanya draft atau siap_berangkat)
            $refreshedShipment = $updated->load(['manifestItems.manifest.vehicle', 'manifestItems.manifest.driver', 'destinationRegion']);
            $activeItem = $refreshedShipment->manifestItems
                ->first(function ($item) {
                    $st = $item->manifest?->status?->value ?? $item->manifest?->status;
                    return in_array($st, ['draft', 'siap_berangkat']);
                });

            if ($activeItem) {
                $this->manifestService->loadItem($activeItem->manifest, $activeItem);
            } else {
                // Auto-create manifest: cari atau buat manifest untuk koridor tujuan paket ini (hanya draft atau siap_berangkat)
                $manifest = $this->autoAssignToManifest($refreshedShipment, $user);
                if ($manifest) {
                    $updated->load(['manifestItems.manifest.vehicle', 'manifestItems.manifest.driver']);
                }
            }

            $manifestInfo = '';
            $finalShipment = $updated->fresh(['manifestItems.manifest.vehicle', 'manifestItems.manifest.driver']);
            $assignedItem = $finalShipment->manifestItems
                ->first(function ($item) {
                    $st = $item->manifest?->status?->value ?? $item->manifest?->status;
                    return in_array($st, ['draft', 'siap_berangkat']);
                });
            if ($assignedItem && $assignedItem->manifest) {
                $m = $assignedItem->manifest;
                $vehicleInfo = $m->vehicle ? "{$m->vehicle->vehicle_type} ({$m->vehicle->plate_number})" : 'Belum ada truk';
                $driverInfo = $m->driver ? $m->driver->name : 'Belum ada driver';
                $manifestInfo = " Dimuat ke Truk: {$vehicleInfo} (Manifest {$m->manifest_number}). Silakan tugaskan kurir & berangkatkan armada pada menu Distribusi.";
            }

            return $this->successResponse(
                $finalShipment,
                "Paket {$cleanResi} berhasil dimuat ke dalam truk.{$manifestInfo}"
            );
        }

        return $this->errorResponse("Tindakan '{$action}' tidak dikenal.", [], 'INVALID_ACTION', 422);
    }

    public function receiveShipment(Request $request, Shipment $shipment): JsonResponse
    {
        $validated = $request->validate([
            'note' => 'nullable|string',
        ]);

        $updated = $this->statusService->transition(
            $shipment,
            ShipmentStatus::DITERIMA_DI_GUDANG,
            $request->user(),
            [
                'note' => $validated['note'] ?? 'Paket telah diterima di Hub Pusat',
                'source' => 'web',
            ]
        );

        return $this->successResponse($updated, 'Paket berhasil diterima di gudang');
    }

    public function sortingQueue(Request $request): JsonResponse
    {
        $shipments = Shipment::with(['destinationRegion', 'service'])
            ->where('current_status', ShipmentStatus::DALAM_SORTIR->value)
            ->orderBy('received_at', 'asc')
            ->get();

        // Group by zone
        $grouped = $shipments->groupBy(function ($item) {
            return $item->destinationRegion?->zone_code ?: 'UNASSIGNED';
        });

        return $this->successResponse($grouped, 'Antrean sortir berhasil dimuat');
    }

    public function sortShipment(Request $request, Shipment $shipment): JsonResponse
    {
        $validated = $request->validate([
            'note' => 'nullable|string',
        ]);

        $updated = $this->statusService->transition(
            $shipment,
            ShipmentStatus::DALAM_SORTIR,
            $request->user(),
            [
                'note' => $validated['note'] ?? 'Paket sedang disortir',
                'source' => 'web',
            ]
        );

        return $this->successResponse($updated, 'Paket masuk ke proses sortir');
    }

    public function preparationQueue(Request $request): JsonResponse
    {
        $shipments = Shipment::with(['destinationRegion', 'service', 'supplier'])
            ->where('current_status', ShipmentStatus::DALAM_PERSIAPAN->value)
            ->orderByDesc('priority_score')
            ->orderBy('scheduled_at')
            ->get();

        return $this->successResponse($shipments, 'Antrean persiapan penjadwalan berhasil dimuat');
    }

    public function prepareShipment(Request $request, Shipment $shipment): JsonResponse
    {
        $validated = $request->validate([
            'note' => 'nullable|string',
        ]);

        $updated = $this->statusService->transition(
            $shipment,
            ShipmentStatus::DALAM_PERSIAPAN,
            $request->user(),
            [
                'note' => $validated['note'] ?? 'Paket siap dijadwalkan',
                'source' => 'web',
            ]
        );

        // Recalculate priority score
        $this->priorityScoringService->calculate($updated);
        // Scheduling is a system rule, not a manual warehouse-staff task. Each package that
        // reaches the ready queue triggers route-corridor greedy allocation automatically.
        $optimization = $this->schedulingService->optimize(null, true, $request->user());

        return $this->successResponse([
            'shipment' => $updated,
            'optimization' => $optimization,
        ], 'Paket siap diproses. Priority scoring dan penjadwalan rute dijalankan otomatis.');
    }

    public function manifests(Request $request): JsonResponse
    {
        // Auto-heal: kaitkan paket yang berstatus dijadwalkan tapi belum masuk manifest
        $orphaned = Shipment::whereIn('current_status', [
                ShipmentStatus::DIJADWALKAN,
            ])
            ->whereDoesntHave('manifestItems')
            ->get();

        foreach ($orphaned as $shipment) {
            $this->autoAssignToManifest($shipment, $request->user());
        }

        $manifests = Manifest::with(['vehicle', 'driver', 'items.shipment.destinationRegion'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->query('per_page', 20));

        return $this->successResponse($manifests->items(), 'Daftar manifest berhasil dimuat');
    }

    public function createManifest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'required|exists:users,id',
            'destination_zone' => 'required|string|max:50',
            'planned_departure_at' => 'nullable|date',
            'priority_algorithm' => 'nullable|string|max:50',
            'optimization_summary' => 'nullable|array',
            'shipment_ids' => 'nullable|array',
            'shipment_ids.*' => 'exists:shipments,id',
        ]);

        $manifest = $this->manifestService->createManifest($validated, $request->user());

        return $this->successResponse($manifest, 'Manifest berhasil dibuat', 201);
    }

    public function showManifest(Manifest $manifest): JsonResponse
    {
        return $this->successResponse(
            $manifest->load(['vehicle', 'driver', 'items.shipment.destinationRegion']),
            'Detail manifest berhasil dimuat'
        );
    }

    public function addManifestItem(Request $request, Manifest $manifest): JsonResponse
    {
        $validated = $request->validate([
            'shipment_id' => 'required|exists:shipments,id',
            'priority_order' => 'nullable|integer',
        ]);

        $shipment = Shipment::findOrFail($validated['shipment_id']);
        $item = $this->manifestService->addItem($manifest, $shipment, $request->user(), $validated['priority_order'] ?? null);

        return $this->successResponse($item, 'Paket berhasil ditambahkan ke manifest', 201);
    }

    public function removeManifestItem(Request $request, Manifest $manifest, ManifestItem $item): JsonResponse
    {
        if ($item->manifest_id !== $manifest->id) {
            return $this->errorResponse('Item tidak ditemukan pada manifest ini.', [], 'NOT_FOUND', 404);
        }

        $this->manifestService->removeItem($manifest, $item, $request->user());

        return $this->successResponse([], 'Paket berhasil dihapus dari manifest');
    }

    public function optimizeScheduling(Request $request): JsonResponse
    {
        $zone = $request->input('zone');
        $result = $this->schedulingService->optimize(
            $zone,
            $request->boolean('commit', false),
            $request->user()
        );

        return $this->successResponse($result, 'Optimasi penjadwalan Greedy berhasil dijalankan');
    }

    public function verifyManifest(Request $request, Manifest $manifest): JsonResponse
    {
        $validated = $request->validate([
            'item_id' => 'required|exists:manifest_items,id',
            'is_verified' => 'required|boolean',
            'note' => 'nullable|string',
        ]);

        $item = ManifestItem::where('manifest_id', $manifest->id)->findOrFail($validated['item_id']);
        $updated = $this->manifestService->verifyItem($manifest, $item, $validated['is_verified'], $validated['note'] ?? null);

        return $this->successResponse($updated, 'Verifikasi paket berhasil diperbarui');
    }

    public function loadManifest(Request $request, Manifest $manifest): JsonResponse
    {
        $validated = $request->validate([
            'item_id' => 'required|exists:manifest_items,id',
        ]);

        $item = ManifestItem::where('manifest_id', $manifest->id)->findOrFail($validated['item_id']);
        $updated = $this->manifestService->loadItem($manifest, $item);

        return $this->successResponse($updated, 'Paket berhasil dimuat ke dalam truk');
    }

    public function readyManifest(Request $request, Manifest $manifest): JsonResponse
    {
        $updated = $this->manifestService->markReadyForDeparture($manifest, $request->user());

        return $this->successResponse($updated, 'Manifest berhasil ditandai siap berangkat');
    }

    public function dispatchManifest(Request $request, Manifest $manifest): JsonResponse
    {
        $validated = $request->validate([
            'driver_id' => 'nullable|exists:users,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'note' => 'nullable|string',
        ]);

        $user = $request->user();

        // 1. Jika driver dipilih / diubah
        if (!empty($validated['driver_id'])) {
            $driver = User::where('id', $validated['driver_id'])
                ->where('role', UserRole::DRIVER->value)
                ->where('is_active', true)
                ->firstOrFail();
            $manifest->driver_id = $driver->id;
        }

        // 2. Jika armada kendaraan dipilih / diubah
        if (!empty($validated['vehicle_id'])) {
            $manifest->vehicle_id = $validated['vehicle_id'];
        }

        // 3. Ubah status manifest menjadi DALAM_PERJALANAN
        $manifest->status = ManifestStatus::DALAM_PERJALANAN;
        $manifest->actual_departure_at = Carbon::now();
        $manifest->save();

        // 4. Ubah status kendaraan menjadi DALAM_PERJALANAN
        if ($manifest->vehicle) {
            $manifest->vehicle->update([
                'status' => VehicleStatus::DALAM_PERJALANAN,
                'current_driver_id' => $manifest->driver_id,
            ]);
        }

        // 5. Ubah semua paket di dalam manifest menjadi DALAM_PENGIRIMAN
        $manifest->load(['items.shipment', 'driver', 'vehicle']);
        foreach ($manifest->items as $item) {
            $shipment = $item->shipment;
            if ($shipment && $shipment->current_status !== ShipmentStatus::DALAM_PENGIRIMAN && $shipment->current_status !== ShipmentStatus::DITERIMA) {
                $this->statusService->transition(
                    $shipment,
                    ShipmentStatus::DALAM_PENGIRIMAN,
                    $user,
                    [
                        'manifest_id' => $manifest->id,
                        'vehicle_id' => $manifest->vehicle_id,
                        'note' => $validated['note'] ?? "Armada resmi diberangkatkan, paket dalam pengiriman oleh driver {$manifest->driver?->name}",
                        'source' => 'web_dispatch',
                    ]
                );
            }
            if (!$item->loaded_at) {
                $item->update([
                    'loaded_at' => Carbon::now(),
                    'verification_status' => VerificationStatus::VERIFIED,
                ]);
            }
        }

        return $this->successResponse(
            $manifest->fresh(['vehicle', 'driver', 'items.shipment.destinationRegion']),
            "Manifest {$manifest->manifest_number} berhasil diberangkatkan! Driver {$manifest->driver?->name} telah ditugaskan dan seluruh paket kini berstatus Dalam Pengiriman."
        );
    }

    public function scanHistory(Request $request): JsonResponse
    {
        $histories = ShipmentStatusHistory::with(['shipment.service', 'shipment.destinationRegion', 'user', 'vehicle'])
            ->orderBy('changed_at', 'desc')
            ->paginate($request->query('per_page', 50));

        return $this->successResponse($histories->items(), 'Riwayat scan berhasil dimuat');
    }

    /**
     * Auto-assign paket ke manifest yang sesuai.
     * 1. Cari manifest aktif/draft yang cocok dengan koridor tujuan paket
     *    dan HANYA berstatus draft atau siap_berangkat (TIDAK BOLEH dalam_perjalanan)
     * 2. Jika tidak ada atau kapasitas truk penuh, buat manifest baru secara otomatis
     */
    private function autoAssignToManifest(Shipment $shipment, User $actor): ?Manifest
    {
        $shipment->loadMissing('destinationRegion');
        $corridor = $this->routePlanningService->corridor($shipment->destinationRegion);

        // 1. Cari manifest aktif/draft yang sudah ada dan cocok dengan koridor (hanya draft atau siap_berangkat)
        $existingManifest = Manifest::with(['vehicle', 'driver'])
            ->whereIn('status', [
                ManifestStatus::DRAFT,
                ManifestStatus::SIAP_BERANGKAT,
            ])
            ->where('destination_zone', $corridor)
            ->latest()
            ->first();

        // Pastikan truk belum overcapacity
        if ($existingManifest && $existingManifest->vehicle) {
            $newWeight = (float) $existingManifest->total_weight + (float) $shipment->weight;
            $maxWeight = (float) $existingManifest->vehicle->max_weight;
            if ($maxWeight > 0 && $newWeight > $maxWeight) {
                // Kapasitas truk penuh, cari atau buat armada/manifest baru
                $existingManifest = null;
            }
        }

        if ($existingManifest) {
            $alreadyAdded = ManifestItem::where('manifest_id', $existingManifest->id)
                ->where('shipment_id', $shipment->id)
                ->first();

            if (!$alreadyAdded) {
                try {
                    $item = $this->manifestService->addItem($existingManifest, $shipment, $actor);
                    $this->manifestService->loadItem($existingManifest, $item);
                } catch (\Exception $e) {
                    $item = ManifestItem::create([
                        'manifest_id' => $existingManifest->id,
                        'shipment_id' => $shipment->id,
                        'priority_order' => $existingManifest->items()->count() + 1,
                        'weight' => $shipment->weight,
                        'volume' => $shipment->volume_weight,
                        'verification_status' => VerificationStatus::VERIFIED,
                        'loaded_at' => Carbon::now(),
                    ]);
                    $this->manifestService->recalculateManifestTotals($existingManifest);
                }
            } else {
                if (!$alreadyAdded->loaded_at) {
                    $this->manifestService->loadItem($existingManifest, $alreadyAdded);
                }
            }

            return $existingManifest->fresh(['vehicle', 'driver', 'items.shipment']);
        }

        // 2. Tidak ada manifest yang cocok atau kapasitas penuh — cari kendaraan & buat manifest baru
        // Prioritas 1: Kendaraan TERSEDIA yang belum memiliki manifest aktif (draft/siap_berangkat/dalam_perjalanan)
        $vehicle = Vehicle::query()
            ->where('status', VehicleStatus::TERSEDIA)
            ->whereDoesntHave('manifests', fn ($q) => $q->whereIn('status', ['draft', 'siap_berangkat', 'dalam_perjalanan']))
            ->orderBy('max_weight', 'desc')
            ->first();

        // Prioritas 2: Kendaraan TERSEDIA yang tidak sedang dalam perjalanan
        if (!$vehicle) {
            $vehicle = Vehicle::query()
                ->where('status', VehicleStatus::TERSEDIA)
                ->whereDoesntHave('manifests', fn ($q) => $q->where('status', 'dalam_perjalanan'))
                ->orderBy('max_weight', 'desc')
                ->first();
        }

        // Prioritas 3: Kendaraan apapun yang tidak sedang dalam perjalanan
        if (!$vehicle) {
            $vehicle = Vehicle::query()
                ->whereDoesntHave('manifests', fn ($q) => $q->where('status', 'dalam_perjalanan'))
                ->orderBy('max_weight', 'desc')
                ->first();
        }

        if (!$vehicle) {
            $vehicle = Vehicle::first();
        }

        if (!$vehicle) {
            return null;
        }

        // Cari driver aktif yang tidak sedang dalam perjalanan
        $driver = $vehicle->currentDriver;
        if (!$driver || !$driver->is_active || $driver->role !== UserRole::DRIVER->value) {
            $driver = User::where('role', UserRole::DRIVER->value)
                ->where('is_active', true)
                ->whereDoesntHave('manifestsAsDriver', fn ($q) => $q->whereIn('status', ['draft', 'siap_berangkat', 'dalam_perjalanan']))
                ->first();
        }

        if (!$driver) {
            $driver = User::where('role', UserRole::DRIVER->value)
                ->where('is_active', true)
                ->whereDoesntHave('manifestsAsDriver', fn ($q) => $q->where('status', 'dalam_perjalanan'))
                ->first();
        }

        if (!$driver) {
            $driver = User::where('role', UserRole::DRIVER->value)
                ->where('is_active', true)
                ->first();
        }

        if (!$driver) {
            return null;
        }

        try {
            $manifest = $this->manifestService->createManifest([
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver->id,
                'destination_zone' => $corridor,
                'priority_algorithm' => 'auto_scan',
                'optimization_summary' => [
                    'auto_created' => true,
                    'trigger' => 'warehouse_scan_load_truck',
                    'corridor' => $corridor,
                    'created_at' => Carbon::now()->toDateTimeString(),
                ],
                'shipment_ids' => [$shipment->id],
            ], $actor);

            // Tandai item loaded & manifest dalam_perjalanan
            $item = $manifest->items()->where('shipment_id', $shipment->id)->first();
            if ($item) {
                $this->manifestService->loadItem($manifest, $item);
            }

            $manifest->update([
                'status' => ManifestStatus::SIAP_BERANGKAT,
            ]);

            $vehicle->update([
                'status' => VehicleStatus::TERSEDIA,
                'current_driver_id' => $driver->id,
            ]);

            return $manifest->fresh(['vehicle', 'driver', 'items.shipment']);
        } catch (\Exception $e) {
            try {
                $manifestNumber = $this->manifestService->generateManifestNumber();
                $manifest = Manifest::create([
                    'manifest_number' => $manifestNumber,
                    'vehicle_id' => $vehicle->id,
                    'driver_id' => $driver->id,
                    'destination_zone' => $corridor,
                    'status' => ManifestStatus::SIAP_BERANGKAT,
                    'priority_algorithm' => 'auto_scan',
                    'optimization_summary' => [
                        'auto_created' => true,
                        'trigger' => 'warehouse_scan_load_truck_fallback',
                        'corridor' => $corridor,
                    ],
                ]);

                ManifestItem::create([
                    'manifest_id' => $manifest->id,
                    'shipment_id' => $shipment->id,
                    'priority_order' => 1,
                    'weight' => $shipment->weight,
                    'volume' => $shipment->volume_weight,
                    'verification_status' => VerificationStatus::VERIFIED,
                    'loaded_at' => Carbon::now(),
                ]);

                $vehicle->update([
                    'status' => VehicleStatus::TERSEDIA,
                    'current_driver_id' => $driver->id,
                ]);

                $this->manifestService->recalculateManifestTotals($manifest);

                return $manifest->fresh(['vehicle', 'driver', 'items.shipment']);
            } catch (\Exception $e2) {
                return null;
            }
        }
    }
}
