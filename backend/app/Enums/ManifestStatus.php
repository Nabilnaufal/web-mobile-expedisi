<?php

namespace App\Enums;

enum ManifestStatus: string
{
    case DRAFT = 'draft';
    case SIAP_BERANGKAT = 'siap_berangkat';
    case DALAM_PERJALANAN = 'dalam_perjalanan';
    case SELESAI = 'selesai';
    case DIBATALKAN = 'dibatalkan';
}
