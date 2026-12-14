<?php

namespace App\Enums;

enum ProductCondition: string
{
    case NewWithTag = 'baru_dengan_tag';
    case NewWithoutTag = 'baru_tanpa_tag';
    case RarelyUsed = 'jarang_dipakai';
    case WellMaintained = 'terawat_dengan_baik';
    case PoorlyMaintained = 'kurang_terawat';
    case AsIs = 'apa_adanya';

    public function label(): string
    {
        return match ($this) {
            self::NewWithTag => 'Baru dengan Tag',
            self::NewWithoutTag => 'Baru tanpa Tag',
            self::RarelyUsed => 'Jarang Dipakai',
            self::WellMaintained => 'Terawat dengan Baik',
            self::PoorlyMaintained => 'Kurang Terawat',
            self::AsIs => 'Apa Adanya',
        };
    }
}
