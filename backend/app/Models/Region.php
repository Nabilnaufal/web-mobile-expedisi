<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'province_name',
        'city_name',
        'district_name',
        'village_name',
        'external_provider_id',
        'zone_code',
        'route_corridor',
        'route_sequence',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'route_sequence' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Region::class, 'parent_id');
    }

    public function internalTariffs(): HasMany
    {
        return $this->hasMany(InternalTariff::class, 'destination_region_id');
    }

    public function getFullNameAttribute(): string
    {
        $parts = array_filter([
            $this->village_name,
            $this->district_name,
            $this->city_name,
            $this->province_name,
        ]);

        return implode(', ', $parts);
    }
}
