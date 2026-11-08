<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RateQuote extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'origin_region_id',
        'destination_region_id',
        'service_id',
        'weight',
        'length',
        'width',
        'height',
        'reference_amount',
        'internal_amount',
        'final_amount',
        'provider_source',
        'fallback_used',
        'request_payload',
        'response_payload',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'length' => 'decimal:2',
            'width' => 'decimal:2',
            'height' => 'decimal:2',
            'reference_amount' => 'decimal:2',
            'internal_amount' => 'decimal:2',
            'final_amount' => 'decimal:2',
            'fallback_used' => 'boolean',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function originRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'origin_region_id');
    }

    public function destinationRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'destination_region_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
