<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ShipmentStatus;
use App\Models\Manifest;
use App\Models\ManifestItem;
use App\Models\Shipment;
use App\Models\ShipmentStatusHistory;
use App\Models\User;
use App\Models\Vehicle;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Services\GreedySchedulingService;
use App\Services\ManifestService;
use App\Services\PriorityScoringService;
use App\Services\ShipmentStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WarehouseController extends BaseApiController
{
    public function __construct(
        protected ShipmentStatusService $statusService,
        protected ManifestService $manifestService,
        protected GreedySchedulingService $schedulingService,
        protected PriorityScoringService $priorityScoringService
    ) {}

    public function resources(): JsonResponse
    {
        return $this->successResponse([
            'vehicles' => Vehicle::query()
                ->where('status', VehicleStatus::TERSEDIA->value)
                ->whereDoesntHave('manifests', fn ($query) => $query->whereIn('status', ['draft', 'siap_berangkat', 'dalam_perjalanan']))
                ->orderBy('code')
                ->get(['id', 'code', 'plate_number', 'vehicle_type', 'max_weight', 'max_volume', 'service_zone', 'status']),
            'drivers' => User::query()
                ->where('role', UserRole::DRIVER->value)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'phone']),
        ], 'Daftar armada dan driver aktif berhasil dimuat');
    }

    public function incomingShipments(Request $request): JsonResponse
    {
        $shipments = Shipment::with(['service', 'originRegion', 'destinationRegion', 'supplier'])
            ->whereIn('current_status', [
                ShipmentStatus::MENUNGGU_PICKUP->value,
                ShipmentStatus::DITERIMA_DI_GUDANG->value,
            ])
            ->orderBy('requested_at', 'asc')
            ->paginate($request->query('per_page', 20));

        return $this->successResponse($shipments->items(), 'Daftar paket masuk berhasil dimuat', 200, [
            'total' => $shipments->total(),
            'current_page' => $shipments->currentPage(),
        ]);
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
        $manifests = Manifest::with(['vehicle', 'driver'])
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

    public function scanHistory(Request $request): JsonResponse
    {
        $histories = ShipmentStatusHistory::with(['shipment.service', 'shipment.destinationRegion', 'user', 'vehicle'])
            ->orderBy('changed_at', 'desc')
            ->paginate($request->query('per_page', 50));

        return $this->successResponse($histories->items(), 'Riwayat scan berhasil dimuat');
    }
}
