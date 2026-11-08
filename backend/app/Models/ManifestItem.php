<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManifestItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'manifest_id',
        'shipment_id',
        'priority_order',
        'weight',
        'volume',
        'verification_status',
        'loaded_at',
        'delivered_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'priority_order' => 'integer',
            'weight' => 'decimal:2',
            'volume' => 'decimal:2',
            'verification_status' => VerificationStatus::class,
            'loaded_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function manifest(): BelongsTo
    {
        return $this->belongsTo(Manifest::class);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
