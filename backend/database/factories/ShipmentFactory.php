<?php

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Models\Region;
use App\Models\Service;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    public function definition(): array
    {
        $weight = fake()->randomFloat(2, 1, 100);
        $length = fake()->numberBetween(10, 80);
        $width = fake()->numberBetween(10, 80);
        $height = fake()->numberBetween(10, 80);
        $volumeWeight = round(($length * $width * $height) / 4000, 2);

        return [
            'tracking_number' => 'AB-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
            'supplier_id' => User::factory()->supplier(),
            'customer_id' => User::factory()->customer(),
            'service_id' => Service::inRandomOrder()->first()?->id ?: 1,
            'origin_region_id' => Region::inRandomOrder()->first()?->id ?: 1,
            'destination_region_id' => Region::inRandomOrder()->first()?->id ?: 2,
            'item_name' => fake()->words(2, true),
            'quantity' => fake()->numberBetween(1, 5),
            'weight' => $weight,
            'length' => $length,
            'width' => $width,
            'height' => $height,
            'volume_weight' => $volumeWeight,
            'shipping_cost' => fake()->numberBetween(20000, 250000),
            'tariff_source' => 'internal',
            'current_status' => ShipmentStatus::MENUNGGU_PICKUP,
            'requested_at' => now(),
        ];
    }
}
