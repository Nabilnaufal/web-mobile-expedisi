<?php

namespace App\Contracts;

interface TariffProviderInterface
{
    /**
     * Calculate tariff based on given parameters.
     *
     * @param array{
     *     origin_region_id: int,
     *     destination_region_id: int,
     *     service_id: int,
     *     weight: float,
     *     length?: float|null,
     *     width?: float|null,
     *     height?: float|null,
     * } $params
     * @return array{
     *     reference_amount: float|null,
     *     internal_amount: float,
     *     final_amount: float,
     *     provider_source: string,
     *     fallback_used: bool,
     *     raw_response?: array|null,
     * }
     */
    public function calculate(array $params): array;
}
