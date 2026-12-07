<?php

namespace App\Support;

/**
 * Pembuat tiket SSO "pintu" — format WAJIB sama persis dengan panduan Superapps YFI
 * yang sudah dipakai modul (lihat app/Support/SsoTicket.php di Control Stock Tooling):
 *
 *   tiket = B . "." . hex( HMAC-SHA256(B, SSO_SECRET_<KODE>) )
 *   B     = base64url("<nik>|<exp>") tanpa padding "="
 *   exp   = detik unix UTC (waktu dibuat + 60)
 *
 * Modul memeriksa tanda tangan, masa berlaku (≤ 120 detik ke depan), dan sekali pakai.
 * Satu kunci per modul: tiket untuk TOOLING tidak bisa dipakai masuk ke SAFETY.
 */
class SsoTicket
{
    public const MAX_TTL = 120;

    public static function make(string $nik, string $secret, ?int $ttl = null, ?int $now = null): string
    {
        $exp = ($now ?? time()) + ($ttl ?? (int) config('yos.sso.ttl', 60));
        $b = rtrim(strtr(base64_encode($nik.'|'.$exp), '+/', '-_'), '=');

        return $b.'.'.hash_hmac('sha256', $b, $secret);
    }

    /**
     * Pemeriksa tiket dengan aturan yang sama seperti modul (tanpa catatan "sekali pakai").
     * Dipakai untuk uji & perintah diagnosa, bukan untuk login.
     */
    public static function verify(string $tiket, string $secret, ?int $now = null): ?string
    {
        [$b, $sig] = explode('.', $tiket, 2) + [1 => ''];

        if ($b === '' || ! hash_equals(hash_hmac('sha256', $b, $secret), $sig)) {
            return null;
        }

        [$nik, $exp] = explode('|', (string) base64_decode(strtr($b, '-_', '+/')), 2) + [1 => ''];
        $left = (int) $exp - ($now ?? time());

        if ($nik === '' || ! ctype_digit($exp) || $left < 0 || $left > self::MAX_TTL) {
            return null;
        }

        return $nik;
    }
}
