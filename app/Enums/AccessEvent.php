<?php

namespace App\Enums;

enum AccessEvent: string
{
    case Login = 'login';
    case LoginFailed = 'login_failed';
    case Logout = 'logout';
    case OpenModule = 'open_module';
    case OpenModuleDenied = 'open_module_denied';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Login',
            self::LoginFailed => 'Login gagal',
            self::Logout => 'Keluar',
            self::OpenModule => 'Buka modul',
            self::OpenModuleDenied => 'Buka modul ditolak',
        };
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $event): array => ['value' => $event->value, 'label' => $event->label()], self::cases());
    }
}
