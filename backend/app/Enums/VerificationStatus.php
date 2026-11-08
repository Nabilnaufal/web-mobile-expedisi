<?php

namespace App\Enums;

enum VerificationStatus: string
{
    case UNVERIFIED = 'unverified';
    case VERIFIED = 'verified';
    case REJECTED = 'rejected';
}
