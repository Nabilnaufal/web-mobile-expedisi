<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalTariff extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'origin_region_id',
        'destination_region_id',
        'destination_zone',
        'minimum_charge',
        'rate_per_kg',
        'rate_per_volume',
        'minimum_weight',
        'volume_divisor',
        'surcharge',
        'effective_from',
        'effective_until',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'minimum_charge' => 'decimal:2',
            'rate_per_kg' => 'decimal:2',
            'rate_per_volume' => 'decimal:2',
            'minimum_weight' => 'decimal:2',
            'surcharge' => 'decimal:2',
            'effective_from' => 'datetime',
            'effective_until' => 'datetime',
            'active' => 'boolean',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function originRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'origin_region_id');
    }

    public function destinationRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'destination_region_id');
    }
}
