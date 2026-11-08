<?php

namespace App\Models;

use App\Enums\ManifestStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Manifest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'manifest_number',
        'vehicle_id',
        'driver_id',
        'destination_zone',
        'planned_departure_at',
        'actual_departure_at',
        'status',
        'priority_algorithm',
        'total_weight',
        'total_volume',
        'package_count',
        'optimization_summary',
    ];

    protected function casts(): array
    {
        return [
            'status' => ManifestStatus::class,
            'planned_departure_at' => 'datetime',
            'actual_departure_at' => 'datetime',
            'total_weight' => 'decimal:2',
            'total_volume' => 'decimal:2',
            'package_count' => 'integer',
            'optimization_summary' => 'array',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ManifestItem::class);
    }
}
