<?php

namespace App\Enums;

enum UserStatus: string
{
    case Active = 'active';

    /** Dinonaktifkan admin (mis. karyawan pindah / keluar). Tidak bisa login & tidak bisa SSO. */
    case Disabled = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Disabled => 'Nonaktif',
        };
    }
}
