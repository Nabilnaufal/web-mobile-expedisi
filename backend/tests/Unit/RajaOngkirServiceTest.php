<?php

namespace Tests\Unit;

use App\Services\RajaOngkirService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RajaOngkirServiceTest extends TestCase
{
    public function test_it_calls_the_current_domestic_cost_endpoint_with_form_data(): void
    {
        config([
            'services.rajaongkir.base_url' => 'https://rajaongkir.komerce.id/api/v1',
            'services.rajaongkir.api_key' => 'test-key',
            'services.rajaongkir.timeout' => 10,
        ]);

        Http::fake([
            'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [['code' => 'jne', 'service' => 'REG', 'cost' => 18000, 'etd' => '1-2']],
            ]),
        ]);

        $result = app(RajaOngkirService::class)->getCost(31555, 68423, 1000, 'jne');

        $this->assertSame('REG', $result[0]['service']);
        $this->assertSame(18000, $result[0]['cost']);
        Http::assertSent(fn ($request) => $request->url() === 'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost'
            && $request->hasHeader('key', 'test-key')
            && $request['origin'] === 31555
            && $request['destination'] === 68423
            && $request['weight'] === 1000
            && $request['courier'] === 'jne');
    }
}
