<?php

namespace App\Services;

use App\Enums\BillingStatus;
use App\Models\Billing;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BillingService
{
    public function confirmPayment(Billing $billing, User $admin, ?string $paymentReference = null, ?string $notes = null): Billing
    {
        return DB::transaction(function () use ($billing, $admin, $paymentReference, $notes) {
            if ($billing->status === BillingStatus::PAID) {
                throw new InvalidArgumentException("Tagihan {$billing->invoice_number} sudah lunas.");
            }

            $billing->update([
                'status' => BillingStatus::PAID,
                'paid_at' => Carbon::now(),
                'confirmed_by' => $admin->id,
                'payment_reference' => $paymentReference ?: $billing->payment_reference,
                'notes' => $notes ?: $billing->notes,
            ]);

            return $billing->fresh(['shipment', 'supplier', 'confirmedByUser']);
        });
    }
}
