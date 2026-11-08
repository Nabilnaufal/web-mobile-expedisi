<?php

namespace App\Enums;

enum VehicleStatus: string
{
    case TERSEDIA = 'tersedia';
    case DALAM_PERJALANAN = 'dalam_perjalanan';
    case PERAWATAN = 'perawatan';
    case NONAKTIF = 'nonaktif';
}
