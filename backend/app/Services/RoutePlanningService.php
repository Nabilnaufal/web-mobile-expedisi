<?php

namespace App\Services;

use App\Models\Region;
use App\Models\Shipment;
use App\Models\Vehicle;

class RoutePlanningService
{
    /** Resolve a stable route corridor from explicit data, or use the expansion-safe fallback. */
    public function corridor(?Region $region): string
    {
        if (!$region) {
            return 'UNASSIGNED';
        }

        if ($region->route_corridor) {
            return $region->route_corridor;
        }

        $province = $this->normalize($region->province_name);

        return match (true) {
            in_array($province, ['ACEH', 'NANGGROE ACEH DARUSSALAM'], true) => 'SUMATERA_UTARA_BARAT',
            in_array($province, ['SUMATERA UTARA', 'SUMUT'], true) => 'SUMATERA_UTARA',
            in_array($province, ['SUMATERA BARAT', 'SUMBAR', 'RIAU', 'KEPULAUAN RIAU'], true) => 'SUMATERA_TENGAH',
            in_array($province, ['JAMBI', 'SUMATERA SELATAN', 'SUMSEL', 'BENGKULU', 'LAMPUNG', 'BANGKA BELITUNG'], true) => 'SUMATERA_SELATAN',
            default => 'PROVINCE_' . $province,
        };
    }

    public function stopOrder(?Region $region): int
    {
        return (int) ($region?->route_sequence ?: 0);
    }

    public function destinationCode(?Region $region): string
    {
        return $region?->zone_code ?: 'UNASSIGNED';
    }

    public function vehicleCanServe(Vehicle $vehicle, ?Region $region): bool
    {
        if (!$vehicle->service_zone) {
            return true;
        }

        $destCode = $this->destinationCode($region);
        $corridor = $this->corridor($region);
        $province = $region ? $this->normalize($region->province_name) : '';

        // Pemetaan alias provinsi pulau sumatera
        $provinceAlias = match (true) {
            in_array($province, ['ACEH', 'NANGGROE ACEH DARUSSALAM'], true) => 'ACEH',
            in_array($province, ['SUMATERA UTARA', 'SUMUT'], true) => 'SUMUT',
            in_array($province, ['SUMATERA BARAT', 'SUMBAR'], true) => 'SUMBAR',
            in_array($province, ['RIAU'], true) => 'RIAU',
            in_array($province, ['KEPULAUAN RIAU', 'KEP RIAU'], true) => 'KEP_RIAU',
            in_array($province, ['JAMBI'], true) => 'JAMBI',
            in_array($province, ['SUMATERA SELATAN', 'SUMSEL'], true) => 'SUMSEL',
            in_array($province, ['BENGKULU'], true) => 'BENGKULU',
            in_array($province, ['LAMPUNG'], true) => 'LAMPUNG',
            in_array($province, ['BANGKA BELITUNG', 'BABEL'], true) => 'BABEL',
            default => $province,
        };

        return in_array($vehicle->service_zone, [
            $destCode,
            $corridor,
            $province,
            $provinceAlias,
        ], true);
    }

    public function shipmentCanJoinRoute(Shipment $shipment, string $route): bool
    {
        return $this->corridor($shipment->destinationRegion) === $route;
    }

    public function manifestCanAcceptRegion(string $manifestRoute, ?Region $region): bool
    {
        return $manifestRoute === $this->destinationCode($region)
            || $manifestRoute === $this->corridor($region);
    }

    public function hub(): array
    {
        return config('logistics.hub');
    }

    public function isActiveOrigin(?Region $region): bool
    {
        $activeProvinces = array_map(fn (string $value) => $this->normalize($value), config('logistics.active_provinces', []));
        return !$region || in_array($this->normalize($region->province_name), $activeProvinces, true);
    }

    private function normalize(?string $value): string
    {
        return str_replace(['-', '  '], [' ', ' '], strtoupper(trim((string) $value)));
    }
}
