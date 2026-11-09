<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierNotificationRead extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'shipment_status_history_id',
        'read_at',
    ];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function history(): BelongsTo
    {
        return $this->belongsTo(ShipmentStatusHistory::class, 'shipment_status_history_id');
    }
}
