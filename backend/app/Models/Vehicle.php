<?php

namespace App\Models;

use App\Enums\VehicleStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'plate_number',
        'vehicle_type',
        'max_weight',
        'max_volume',
        'service_zone',
        'status',
        'current_driver_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => VehicleStatus::class,
            'max_weight' => 'decimal:2',
            'max_volume' => 'decimal:2',
        ];
    }

    public function currentDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_driver_id');
    }

    public function manifests(): HasMany
    {
        return $this->hasMany(Manifest::class);
    }
}
