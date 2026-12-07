<?php

namespace Tests\Unit;

use App\Support\SsoTicket;
use Tests\TestCase;

/**
 * Tiket YOS harus lolos pemeriksaan modul. Pemeriksa di bawah adalah salinan logika
 * App\Support\SsoTicket::nik() milik Control Stock Tooling (tanpa catatan cache sekali pakai).
 */
class SsoTicketTest extends TestCase
{
    private const SECRET = 'tooling-sso-secret-untuk-test-minimal-32-karakter';

    public function test_format_tiket_sama_dengan_panduan_superapps(): void
    {
        $tiket = SsoTicket::make('90011', self::SECRET, 60, now: 1_800_000_000);

        [$b, $sig] = explode('.', $tiket, 2);

        $this->assertSame('OTAwMTF8MTgwMDAwMDA2MA', $b, 'B = base64url("90011|1800000060") tanpa padding');
        $this->assertSame(hash_hmac('sha256', $b, self::SECRET), $sig);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $sig);
    }

    public function test_tiket_lolos_pemeriksa_milik_modul_tooling(): void
    {
        $tiket = SsoTicket::make('90011', self::SECRET);

        $this->assertSame('90011', $this->toolingVerifier($tiket, self::SECRET));
    }

    public function test_nik_dengan_huruf_titik_dan_strip_tetap_utuh(): void
    {
        $tiket = SsoTicket::make('YFI-2024.07', self::SECRET);

        $this->assertSame('YFI-2024.07', $this->toolingVerifier($tiket, self::SECRET));
    }

    public function test_tiket_untuk_modul_lain_ditolak(): void
    {
        $tiket = SsoTicket::make('90011', 'kunci-safety-patrol-yang-berbeda-minimal-32-karakter');

        $this->assertNull($this->toolingVerifier($tiket, self::SECRET));
    }

    public function test_tiket_kedaluwarsa_ditolak(): void
    {
        $tiket = SsoTicket::make('90011', self::SECRET, 60, now: time() - 61);

        $this->assertNull($this->toolingVerifier($tiket, self::SECRET));
        $this->assertNull(SsoTicket::verify($tiket, self::SECRET));
    }

    public function test_tiket_yang_diubah_ditolak(): void
    {
        $tiket = SsoTicket::make('90011', self::SECRET);
        $palsu = rtrim(strtr(base64_encode('000001|'.(time() + 60)), '+/', '-_'), '=').'.'.explode('.', $tiket)[1];

        $this->assertNull($this->toolingVerifier($palsu, self::SECRET));
    }

    /** Salinan App\Support\SsoTicket::nik() di repo yahata-control-stock. */
    private function toolingVerifier(string $tiket, string $secret): ?string
    {
        [$b, $sig] = explode('.', $tiket, 2) + [1 => ''];

        if ($b === '' || ! hash_equals(hash_hmac('sha256', $b, $secret), $sig)) {
            return null;
        }

        [$nik, $exp] = explode('|', (string) base64_decode(strtr($b, '-_', '+/')), 2) + [1 => ''];
        $left = (int) $exp - time();

        if ($nik === '' || ! ctype_digit($exp) || $left < 0 || $left > 120) {
            return null;
        }

        return $nik;
    }
}
