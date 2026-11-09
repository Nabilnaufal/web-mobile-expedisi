<?php

namespace App\Services;

use App\Models\Region;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RajaOngkirService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected int $timeout;
    protected string $courier;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.rajaongkir.base_url', env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1')), '/');
        $this->apiKey = config('services.rajaongkir.api_key', env('RAJAONGKIR_API_KEY', ''));
        $this->timeout = (int) config('services.rajaongkir.timeout', env('RAJAONGKIR_TIMEOUT', 10));
        $this->courier = strtolower((string) config('services.rajaongkir.courier', 'jne'));
    }

    public function searchProvinces(): ?array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders(['key' => $this->apiKey])
                ->acceptJson()
                ->get("{$this->baseUrl}/destination/province");

            if ($response->successful() && $response->json('meta.code') === 200) {
                return $response->json('data');
            }
        } catch (\Throwable $e) {
            Log::warning('RajaOngkir searchProvinces failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    public function searchCities(?int $provinceId = null): ?array
    {
        return $provinceId ? $this->searchDomesticDestinations((string) $provinceId) : null;
    }

    public function searchDomesticDestinations(string $search): ?array
    {
        if (blank($this->apiKey) || blank(trim($search))) {
            return null;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->withHeaders(['key' => $this->apiKey])
                ->get("{$this->baseUrl}/destination/domestic-destination", [
                    'search' => $search,
                    'limit' => 20,
                    'offset' => 0,
                ]);

            if ($response->successful() && $response->json('meta.code') === 200) {
                return $response->json('data');
            }
        } catch (\Throwable $e) {
            Log::warning('RajaOngkir destination search failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    public function searchCitiesByProvince(int $provinceId): ?array
    {
        return $this->getDestinationList("{$this->baseUrl}/destination/city/{$provinceId}", 'RajaOngkir city search failed');
    }

    public function searchDistrictsByCity(int $cityId): ?array
    {
        return $this->getDestinationList("{$this->baseUrl}/destination/district/{$cityId}", 'RajaOngkir district search failed');
    }

    private function getDestinationList(string $url, string $logMessage): ?array
    {
        if (blank($this->apiKey)) {
            return null;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->withHeaders(['key' => $this->apiKey])
                ->get($url);

            if ($response->successful() && $response->json('meta.code') === 200) {
                return $response->json('data');
            }
        } catch (\Throwable $e) {
            Log::warning($logMessage, ['error' => $e->getMessage()]);
        }

        return null;
    }

    public function resolveDestinationId(Region $region): ?int
    {
        $search = trim((string) ($region->district_name ?: $region->city_name));

        return Cache::remember("rajaongkir:destination:{$region->id}:" . sha1($search), now()->addDays(30), function () use ($search, $region) {
            $results = $this->searchDomesticDestinations($search);
            if (!$results) {
                return null;
            }

            $city = strtolower((string) $region->city_name);
            $district = strtolower((string) $region->district_name);
            $match = collect($results)->sortByDesc(function (array $result) use ($city, $district) {
                $score = 0;
                if ($city && strtolower((string) ($result['city_name'] ?? '')) === $city) {
                    $score += 2;
                }
                if ($district && strtolower((string) ($result['district_name'] ?? '')) === $district) {
                    $score += 3;
                }

                return $score;
            })->first();

            return isset($match['id']) ? (int) $match['id'] : null;
        });
    }

    public function resolveDistrictId(Region $region): ?int
    {
        // Khusus Hub MMTC (Medan Estate / Percut Sei Tuan)
        if ($region->zone_code === 'MMTC' || str_contains(strtoupper((string) $region->district_name), 'PERCUT')) {
            return 3556; // District ID Percut Sei Tuan, Deli Serdang
        }

        // Jika wilayah dibuat dari seleksi RajaOngkir di frontend (berformat RAJA_xxx)
        if (str_starts_with((string) $region->zone_code, 'RAJA_') && is_numeric($region->external_provider_id) && (int) $region->external_provider_id > 0) {
            return (int) $region->external_provider_id;
        }

        return Cache::remember("rajaongkir:district:{$region->id}", now()->addDays(30), function () use ($region) {
            if (!empty($region->external_provider_id) && is_numeric($region->external_provider_id) && (int) $region->external_provider_id > 0 && str_starts_with((string) $region->zone_code, 'RAJA_')) {
                return (int) $region->external_provider_id;
            }

            $province = collect($this->searchProvinces() ?: [])->first(function (array $item) use ($region) {
                return $this->samePlace($item['name'] ?? '', $region->province_name);
            });
            if (!$province) {
                return null;
            }

            $city = collect($this->searchCitiesByProvince((int) $province['id']) ?: [])->first(function (array $item) use ($region) {
                return $this->samePlace($item['name'] ?? '', $region->city_name);
            });
            if (!$city) {
                return null;
            }

            $district = collect($this->searchDistrictsByCity((int) $city['id']) ?: [])->first(function (array $item) use ($region) {
                return $this->samePlace($item['name'] ?? '', $region->district_name);
            });

            return isset($district['id']) ? (int) $district['id'] : null;
        });
    }

    private function samePlace(?string $first, ?string $second): bool
    {
        $normalize = fn (?string $value) => preg_replace('/\s+/', ' ', trim(str_replace(['KABUPATEN ', 'KOTA ', 'NANGGROE ACEH DARUSSALAM (NAD)'], [' ', ' ', 'ACEH'], strtoupper((string) $value))));
        return $normalize($first) === $normalize($second);
    }

    public function getCost(int $originCityId, int $destinationCityId, int $weightInGrams, string $courier = 'jne'): ?array
    {
        if (blank($this->apiKey)) {
            Log::warning('RajaOngkir tariff request skipped because the API key is not configured.');
            return null;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->withHeaders(['key' => $this->apiKey])
                ->asForm()
                ->post("{$this->baseUrl}/calculate/domestic-cost", [
                    'origin' => $originCityId,
                    'destination' => $destinationCityId,
                    'weight' => $weightInGrams,
                    'courier' => $courier,
                ]);

            if ($response->successful() && $response->json('meta.code') === 200) {
                return $response->json('data');
            }

            Log::warning('RajaOngkir tariff request was rejected.', [
                'status' => $response->status(),
                'provider_status' => $response->json('meta.code'),
            ]);
        } catch (\Throwable $e) {
            Log::warning('RajaOngkir getCost failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    public function getDistrictCost(int $originDistrictId, int $destinationDistrictId, int $weightInGrams, string $courier = 'jne'): ?array
    {
        if (blank($this->apiKey)) {
            return null;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->withHeaders(['key' => $this->apiKey])
                ->asForm()
                ->post("{$this->baseUrl}/calculate/district/domestic-cost", [
                    'origin' => $originDistrictId,
                    'destination' => $destinationDistrictId,
                    'weight' => $weightInGrams,
                    'courier' => $courier,
                    'price' => 'lowest',
                ]);

            if ($response->successful() && $response->json('meta.code') === 200) {
                return $response->json('data');
            }
        } catch (\Throwable $e) {
            Log::warning('RajaOngkir district tariff request failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    public function courier(): string
    {
        return $this->courier;
    }
}
