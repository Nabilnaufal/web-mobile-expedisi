<?php

namespace App\Services;

use App\Enums\BillingStatus;
use App\Enums\ShipmentStatus;
use App\Models\Billing;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function getShipmentsReport(array $filters = []): array
    {
        $query = Shipment::query();

        if (!empty($filters['start_date'])) {
            $query->whereDate('requested_at', '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $query->whereDate('requested_at', '<=', $filters['end_date']);
        }
        if (!empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }

        $totalCount = (clone $query)->count();
        $totalWeight = (clone $query)->sum('weight');
        $totalShippingCost = (clone $query)->sum('shipping_cost');

        $byStatus = (clone $query)->select('current_status', DB::raw('count(*) as count'))
            ->groupBy('current_status')
            ->pluck('count', 'current_status')
            ->toArray();

        return [
            'summary' => [
                'total_shipments' => $totalCount,
                'total_weight_kg' => round((float) $totalWeight, 2),
                'total_shipping_cost' => round((float) $totalShippingCost, 2),
            ],
            'by_status' => $byStatus,
            'generated_at' => Carbon::now()->toIso8601String(),
        ];
    }

    public function getBillingsReport(array $filters = []): array
    {
        $query = Billing::query();

        if (!empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        $totalBillings = (clone $query)->count();
        $totalAmount = (clone $query)->sum('amount');
        $totalPaid = (clone $query)->where('status', BillingStatus::PAID->value)->sum('amount');
        $totalUnpaid = (clone $query)->where('status', BillingStatus::UNPAID->value)->sum('amount');

        $byStatus = (clone $query)->select('status', DB::raw('count(*) as count, sum(amount) as sum_amount'))
            ->groupBy('status')
            ->get()
            ->keyBy('status')
            ->toArray();

        return [
            'summary' => [
                'total_invoices' => $totalBillings,
                'total_amount' => round((float) $totalAmount, 2),
                'total_paid' => round((float) $totalPaid, 2),
                'total_unpaid' => round((float) $totalUnpaid, 2),
            ],
            'by_status' => $byStatus,
            'generated_at' => Carbon::now()->toIso8601String(),
        ];
    }

    public function getDeliveryPerformance(array $filters = []): array
    {
        $totalDelivered = Shipment::where('current_status', ShipmentStatus::DITERIMA->value)->count();
        $totalFailed = Shipment::where('current_status', ShipmentStatus::GAGAL_ANTAR->value)->count();
        $totalInTransit = Shipment::where('current_status', ShipmentStatus::DALAM_PENGIRIMAN->value)->count();

        $completedShipments = $totalDelivered + $totalFailed;
        $successRate = $completedShipments > 0 ? round(($totalDelivered / $completedShipments) * 100, 2) : 100.0;

        return [
            'total_delivered' => $totalDelivered,
            'total_failed' => $totalFailed,
            'total_in_transit' => $totalInTransit,
            'success_rate_percent' => $successRate,
            'generated_at' => Carbon::now()->toIso8601String(),
        ];
    }

    public function getShipmentsExportData(array $filters = []): Collection
    {
        $query = Shipment::with(['service', 'originRegion', 'destinationRegion', 'supplier']);

        if (!empty($filters['start_date'])) {
            $query->whereDate('requested_at', '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $query->whereDate('requested_at', '<=', $filters['end_date']);
        }
        if (!empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }

        return $query->orderBy('requested_at', 'desc')->get();
    }

    public function getBillingsExportData(array $filters = []): Collection
    {
        $query = Billing::with(['shipment', 'supplier', 'confirmedByUser']);

        if (!empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }
}
