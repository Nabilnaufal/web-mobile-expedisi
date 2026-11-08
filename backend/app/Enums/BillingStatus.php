<?php

namespace App\Enums;

enum BillingStatus: string
{
    case UNPAID = 'unpaid';
    case PENDING_CONFIRMATION = 'pending_confirmation';
    case PAID = 'paid';
    case CANCELLED = 'cancelled';
}
