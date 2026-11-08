<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tracking_number',
        'supplier_id',
        'sender_name',
        'sender_phone',
        'customer_id',
        'service_id',
        'origin_region_id',
        'destination_region_id',
        'pickup_address',
        'pickup_latitude',
        'pickup_longitude',
        'pickup_distance_km',
        'delivery_address',
        'delivery_latitude',
        'delivery_longitude',
        'recipient_name',
        'recipient_phone',
        'item_name',
        'quantity',
        'weight',
        'length',
        'width',
        'height',
        'volume_weight',
        'shipping_cost',
        'tariff_source',
        'current_status',
        'priority_score',
        'priority_breakdown',
        'requested_at',
        'received_at',
        'scheduled_at',
        'delivered_at',
        'failed_delivery_reason',
        'failed_delivery_note',
    ];

    protected function casts(): array
    {
        return [
            'current_status' => ShipmentStatus::class,
            'quantity' => 'integer',
            'weight' => 'decimal:2',
            'length' => 'decimal:2',
            'width' => 'decimal:2',
            'height' => 'decimal:2',
            'volume_weight' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'priority_score' => 'decimal:2',
            'pickup_latitude' => 'decimal:7',
            'pickup_longitude' => 'decimal:7',
            'pickup_distance_km' => 'decimal:2',
            'delivery_latitude' => 'decimal:7',
            'delivery_longitude' => 'decimal:7',
            'priority_breakdown' => 'array',
            'requested_at' => 'datetime',
            'received_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supplier_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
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

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ShipmentStatusHistory::class)->orderBy('changed_at', 'desc');
    }

    public function billing(): HasOne
    {
        return $this->hasOne(Billing::class);
    }

    public function manifestItems(): HasMany
    {
        return $this->hasMany(ManifestItem::class);
    }
}
