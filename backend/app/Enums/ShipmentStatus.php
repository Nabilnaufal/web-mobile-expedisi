<?php

namespace App\Enums;

enum ShipmentStatus: string
{
    case MENUNGGU_PICKUP = 'menunggu_pickup';
    case BERHASIL_PICKUP = 'berhasil_pickup';
    case DITERIMA_DI_GUDANG = 'diterima_di_gudang';
    case DALAM_SORTIR = 'dalam_sortir';
    case DALAM_PERSIAPAN = 'dalam_persiapan';
    case DIJADWALKAN = 'dijadwalkan';
    case DALAM_PENGIRIMAN = 'dalam_pengiriman';
    case DITERIMA = 'diterima';
    case GAGAL_ANTAR = 'gagal_antar';
    case DIBATALKAN = 'dibatalkan';

    public function canTransitionTo(ShipmentStatus $target): bool
    {
        if ($this === $target) {
            return false;
        }

        return match ($this) {
            self::MENUNGGU_PICKUP => in_array($target, [
                self::BERHASIL_PICKUP,
                self::DITERIMA_DI_GUDANG,
                self::DALAM_PENGIRIMAN,
                self::DIBATALKAN,
            ]),
            self::BERHASIL_PICKUP => in_array($target, [
                self::DITERIMA_DI_GUDANG,
                self::DALAM_PENGIRIMAN,
                self::DIBATALKAN,
            ]),
            self::DITERIMA_DI_GUDANG => in_array($target, [
                self::DALAM_SORTIR,
                self::DIJADWALKAN,
                self::DALAM_PENGIRIMAN,
                self::DIBATALKAN,
            ]),
            self::DALAM_SORTIR => in_array($target, [
                self::DALAM_PERSIAPAN,
                self::DIJADWALKAN,
                self::DALAM_PENGIRIMAN,
            ]),
            self::DALAM_PERSIAPAN => in_array($target, [
                self::DIJADWALKAN,
                self::DALAM_PENGIRIMAN,
            ]),
            self::DIJADWALKAN => in_array($target, [
                self::DALAM_PENGIRIMAN,
                self::DALAM_PERSIAPAN,
            ]),
            self::DALAM_PENGIRIMAN => in_array($target, [
                self::DITERIMA,
                self::GAGAL_ANTAR,
            ]),
            self::GAGAL_ANTAR => in_array($target, [
                self::DIJADWALKAN,
                self::DALAM_PENGIRIMAN,
            ]),
            self::DITERIMA, self::DIBATALKAN => false,
        };
    }
}
