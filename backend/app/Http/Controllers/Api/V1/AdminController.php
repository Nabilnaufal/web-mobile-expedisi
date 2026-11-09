<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Models\Billing;
use App\Models\InternalTariff;
use App\Models\Region;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AuditLogService;
use App\Services\BillingService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminController extends BaseApiController
{
    public function __construct(
        protected BillingService $billingService,
        protected ReportService $reportService,
        protected AuditLogService $auditLogService
    ) {}

    // ==================== USERS (STAFF & DRIVER ONLY) ====================

    public function getUsers(Request $request): JsonResponse
    {
        // Kepala Gudang hanya mengelola staf operasional (Driver dan Warehouse Staff)
        $query = User::whereIn('role', [UserRole::DRIVER->value, UserRole::WAREHOUSE_STAFF->value]);

        if ($role = $request->query('role')) {
            if (in_array($role, [UserRole::DRIVER->value, UserRole::WAREHOUSE_STAFF->value])) {
                $query->where('role', $role);
            }
        }
        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $users = $query->paginate($request->query('per_page', 50));

        return $this->successResponse($users->items(), 'Daftar staf berhasil dimuat', 200, [
            'total' => $users->total(),
            'current_page' => $users->currentPage(),
        ]);
    }

    public function createUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => ['required', Rule::in([UserRole::DRIVER->value, UserRole::WAREHOUSE_STAFF->value])],
            'phone' => 'nullable|string|max:30',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => true,
        ]);

        $this->auditLogService->log('user.created', $user, null, $user->toArray(), $request->user(), $request);

        return $this->successResponse($user, 'Staf berhasil dibuat', 201);
    }

    public function showUser(User $user): JsonResponse
    {
        $userRole = $user->role instanceof UserRole ? $user->role->value : $user->role;
        if (!in_array($userRole, [UserRole::DRIVER->value, UserRole::WAREHOUSE_STAFF->value])) {
            return $this->errorResponse('Akses ditolak. Kepala Gudang hanya dapat melihat data staf gudang dan kurir.', [], 'FORBIDDEN', 403);
        }

        return $this->successResponse($user->load(['driverProfile']), 'Detail staf berhasil dimuat');
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $userRole = $user->role instanceof UserRole ? $user->role->value : $user->role;
        if (!in_array($userRole, [UserRole::DRIVER->value, UserRole::WAREHOUSE_STAFF->value])) {
            return $this->errorResponse('Akses ditolak. Kepala Gudang hanya dapat mengubah akun staf gudang dan kurir.', [], 'FORBIDDEN', 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable|string|max:30',
            'role' => ['sometimes', Rule::in([UserRole::DRIVER->value, UserRole::WAREHOUSE_STAFF->value])],
            'password' => 'nullable|string|min:6',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $old = $user->toArray();
        $user->update($validated);

        $this->auditLogService->log('user.updated', $user, $old, $user->toArray(), $request->user(), $request);

        return $this->successResponse($user, 'Data staf berhasil diperbarui');
    }

    public function activateUser(Request $request, User $user): JsonResponse
    {
        $userRole = $user->role instanceof UserRole ? $user->role->value : $user->role;
        if (!in_array($userRole, [UserRole::DRIVER->value, UserRole::WAREHOUSE_STAFF->value])) {
            return $this->errorResponse('Akses ditolak. Anda hanya berhak mengaktifkan akun staf gudang dan kurir.', [], 'FORBIDDEN', 403);
        }

        $user->update(['is_active' => true]);
        $this->auditLogService->log('user.activated', $user, null, ['is_active' => true], $request->user(), $request);

        return $this->successResponse($user, 'Akun staf berhasil diaktifkan');
    }

    public function deactivateUser(Request $request, User $user): JsonResponse
    {
        $userRole = $user->role instanceof UserRole ? $user->role->value : $user->role;
        if (!in_array($userRole, [UserRole::DRIVER->value, UserRole::WAREHOUSE_STAFF->value])) {
            return $this->errorResponse('Akses ditolak. Anda hanya berhak menonaktifkan akun staf gudang dan kurir.', [], 'FORBIDDEN', 403);
        }

        $user->update(['is_active' => false]);
        $this->auditLogService->log('user.deactivated', $user, null, ['is_active' => false], $request->user(), $request);

        return $this->successResponse($user, 'Akun staf berhasil dinonaktifkan');
    }

    // ==================== REGIONS ====================

    public function getRegions(Request $request): JsonResponse
    {
        $regions = Region::paginate($request->query('per_page', 50));
        return $this->successResponse($regions->items(), 'Daftar wilayah berhasil dimuat');
    }

    public function createRegion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'province_name' => 'required|string|max:255',
            'city_name' => 'nullable|string|max:255',
            'district_name' => 'nullable|string|max:255',
            'village_name' => 'nullable|string|max:255',
            'external_provider_id' => 'nullable|string|max:50',
            'zone_code' => 'nullable|string|max:50',
            'route_corridor' => 'nullable|string|max:80',
            'route_sequence' => 'nullable|integer|min:0',
            'parent_id' => 'nullable|exists:regions,id',
        ]);

        $region = Region::create($validated);
        return $this->successResponse($region, 'Wilayah berhasil dibuat', 201);
    }

    public function updateRegion(Request $request, Region $region): JsonResponse
    {
        $validated = $request->validate([
            'province_name' => 'sometimes|required|string|max:255',
            'city_name' => 'nullable|string|max:255',
            'district_name' => 'nullable|string|max:255',
            'village_name' => 'nullable|string|max:255',
            'external_provider_id' => 'nullable|string|max:50',
            'zone_code' => 'nullable|string|max:50',
            'route_corridor' => 'nullable|string|max:80',
            'route_sequence' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $region->update($validated);
        return $this->successResponse($region, 'Wilayah berhasil diperbarui');
    }

    // ==================== SERVICES ====================

    public function getServices(): JsonResponse
    {
        return $this->successResponse(Service::all(), 'Daftar layanan berhasil dimuat');
    }

    public function createService(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|unique:services,code|max:50',
            'name' => 'required|string|max:255',
            'service_type' => 'required|string|max:50',
            'description' => 'nullable|string',
            'estimated_days' => 'nullable|string|max:50',
        ]);

        $service = Service::create($validated);
        return $this->successResponse($service, 'Layanan berhasil dibuat', 201);
    }

    public function updateService(Request $request, Service $service): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'service_type' => 'sometimes|required|string|max:50',
            'description' => 'nullable|string',
            'estimated_days' => 'nullable|string|max:50',
            'active' => 'nullable|boolean',
        ]);

        $service->update($validated);
        return $this->successResponse($service, 'Layanan berhasil diperbarui');
    }

    // ==================== TARIFFS ====================

    public function getTariffs(Request $request): JsonResponse
    {
        $tariffs = InternalTariff::with(['service', 'originRegion', 'destinationRegion'])->paginate(20);
        return $this->successResponse($tariffs->items(), 'Daftar tarif berhasil dimuat');
    }

    public function createTariff(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'origin_region_id' => 'nullable|exists:regions,id',
            'destination_region_id' => 'required|exists:regions,id',
            'destination_zone' => 'nullable|string|max:50',
            'minimum_charge' => 'required|numeric|min:0',
            'rate_per_kg' => 'nullable|numeric|min:0',
            'rate_per_volume' => 'nullable|numeric|min:0',
            'minimum_weight' => 'nullable|numeric|min:0',
            'volume_divisor' => 'nullable|integer',
            'surcharge' => 'nullable|numeric|min:0',
        ]);

        $tariff = InternalTariff::create($validated);
        return $this->successResponse($tariff, 'Tarif internal berhasil dibuat', 201);
    }

    public function updateTariff(Request $request, InternalTariff $tariff): JsonResponse
    {
        $validated = $request->validate([
            'minimum_charge' => 'sometimes|required|numeric|min:0',
            'rate_per_kg' => 'nullable|numeric|min:0',
            'rate_per_volume' => 'nullable|numeric|min:0',
            'minimum_weight' => 'nullable|numeric|min:0',
            'volume_divisor' => 'nullable|integer',
            'surcharge' => 'nullable|numeric|min:0',
            'active' => 'nullable|boolean',
        ]);

        $tariff->update($validated);
        return $this->successResponse($tariff, 'Tarif internal berhasil diperbarui');
    }

    // ==================== VEHICLES ====================

    public function getVehicles(Request $request): JsonResponse
    {
        return $this->successResponse(Vehicle::with('currentDriver')->get(), 'Daftar kendaraan berhasil dimuat');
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
        ]);

        $vehicle = Vehicle::create($validated);
        return $this->successResponse($vehicle, 'Kendaraan berhasil dibuat', 201);
    }

    public function updateVehicle(Request $request, Vehicle $vehicle): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_type' => 'sometimes|string|max:50',
            'max_weight' => 'sometimes|numeric|min:1',
            'max_volume' => 'nullable|numeric|min:0.1',
            'service_zone' => 'nullable|string|max:50',
            'status' => 'sometimes|string',
            'current_driver_id' => 'nullable|exists:users,id',
        ]);

        $vehicle->update($validated);
        return $this->successResponse($vehicle, 'Kendaraan berhasil diperbarui');
    }

    // ==================== DRIVERS ====================

    public function getDrivers(): JsonResponse
    {
        $drivers = User::where('role', UserRole::DRIVER->value)
            ->with('driverProfile')
            ->get();

        return $this->successResponse($drivers, 'Daftar driver berhasil dimuat');
    }

    // ==================== BILLINGS ====================

    public function getBillings(Request $request): JsonResponse
    {
        $query = Billing::with(['shipment', 'supplier', 'confirmedByUser'])->orderBy('created_at', 'desc');
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $billings = $query->paginate($request->query('per_page', 20));
        return $this->successResponse($billings->items(), 'Daftar tagihan berhasil dimuat');
    }

    public function showBilling(Billing $billing): JsonResponse
    {
        return $this->successResponse($billing->load(['shipment', 'supplier', 'confirmedByUser']), 'Detail tagihan berhasil dimuat');
    }

    public function confirmPayment(Request $request, Billing $billing): JsonResponse
    {
        $validated = $request->validate([
            'payment_reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $updated = $this->billingService->confirmPayment(
            $billing,
            $request->user(),
            $validated['payment_reference'] ?? null,
            $validated['notes'] ?? null
        );

        $this->auditLogService->log('billing.confirmed', $updated, null, $updated->toArray(), $request->user(), $request);

        return $this->successResponse($updated, 'Pembayaran berhasil dikonfirmasi');
    }

    // ==================== REPORTS ====================

    public function shipmentsReport(Request $request): JsonResponse
    {
        $report = $this->reportService->getShipmentsReport($request->all());
        return $this->successResponse($report, 'Laporan pengiriman berhasil dibuat');
    }

    public function exportShipmentsCsv(Request $request)
    {
        $shipments = $this->reportService->getShipmentsExportData($request->all());
        $filename = 'laporan-pengiriman-' . date('Ymd-His') . '.csv';

        $callback = function () use ($shipments) {
            $handle = fopen('php://output', 'w');
            // Write BOM for Excel UTF-8 compatibility
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No Resi',
                'Nama Barang',
                'Layanan',
                'Pengirim',
                'Penerima',
                'No Telp Penerima',
                'Tujuan',
                'Alamat Tujuan',
                'Berat (kg)',
                'Biaya Kirim (Rp)',
                'Status',
                'Tgl Permintaan',
                'Tgl Diterima Gudang',
                'Tgl Selesai Terkirim',
            ]);

            foreach ($shipments as $s) {
                $statusVal = $s->current_status instanceof \App\Enums\ShipmentStatus ? $s->current_status->value : $s->current_status;
                fputcsv($handle, [
                    $s->tracking_number,
                    $s->item_name,
                    $s->service?->name ?? '-',
                    $s->sender_name ?? $s->supplier?->name ?? '-',
                    $s->recipient_name,
                    $s->recipient_phone,
                    $s->destinationRegion?->full_name ?? '-',
                    $s->delivery_address,
                    $s->weight,
                    $s->shipping_cost,
                    $statusVal,
                    $s->requested_at ? (string) $s->requested_at : '-',
                    $s->received_at ? (string) $s->received_at : '-',
                    $s->delivered_at ? (string) $s->delivered_at : '-',
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function billingsReport(Request $request): JsonResponse
    {
        $report = $this->reportService->getBillingsReport($request->all());
        return $this->successResponse($report, 'Laporan tagihan berhasil dibuat');
    }

    public function exportBillingsCsv(Request $request)
    {
        $billings = $this->reportService->getBillingsExportData($request->all());
        $filename = 'laporan-tagihan-' . date('Ymd-His') . '.csv';

        $callback = function () use ($billings) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No Invoice',
                'No Resi Terkait',
                'Supplier / Pengirim',
                'Jumlah Tagihan (Rp)',
                'Status Pembayaran',
                'Referensi Pembayaran',
                'Tgl Invoice Dibuat',
                'Tgl Jatuh Tempo',
                'Tgl Dikonfirmasi Lunas',
                'Dikonfirmasi Oleh',
                'Catatan',
            ]);

            foreach ($billings as $b) {
                $statusVal = $b->status instanceof \App\Enums\BillingStatus ? $b->status->value : $b->status;
                fputcsv($handle, [
                    $b->invoice_number,
                    $b->shipment?->tracking_number ?? '-',
                    $b->supplier?->name ?? '-',
                    $b->amount,
                    $statusVal,
                    $b->payment_reference ?? '-',
                    $b->created_at ? (string) $b->created_at : '-',
                    $b->due_at ? (string) $b->due_at : '-',
                    $b->paid_at ? (string) $b->paid_at : '-',
                    $b->confirmedByUser?->name ?? '-',
                    $b->notes ?? '-',
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function deliveryPerformanceReport(Request $request): JsonResponse
    {
        $report = $this->reportService->getDeliveryPerformance($request->all());
        return $this->successResponse($report, 'Laporan performa pengiriman berhasil dibuat');
    }
}
