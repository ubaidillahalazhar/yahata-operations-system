<?php

namespace App\Services;

use App\Models\Module;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengambil angka "jendela" dari tiap modul (server YOS → server modul) untuk dashboard gabungan.
 *
 * - Kunci API dikirim dari server, tidak pernah sampai ke browser.
 * - Hasil disimpan di cache (YOS_DASHBOARD_CACHE detik) supaya modul tidak dipanggil setiap
 *   halaman dibuka. Gagal → disimpan 30 detik saja agar cepat pulih.
 * - Modul lambat / mati tidak membuat portal ikut macet (batas waktu YOS_DASHBOARD_TIMEOUT).
 */
class ModuleDashboardService
{
    public const STATUS_OK = 'ok';

    public const STATUS_ERROR = 'error';

    public const STATUS_NO_KEY = 'no_key';

    public const STATUS_NO_DASHBOARD = 'no_dashboard';

    private const FAILURE_CACHE_SECONDS = 30;

    public function __construct(private readonly DashboardNormalizer $normalizer) {}

    /**
     * @param  iterable<Module>  $modules
     * @return array<string, array<string, mixed>> keyed by kode modul
     */
    public function forModules(iterable $modules, bool $fresh = false): array
    {
        $result = [];

        foreach ($modules as $module) {
            $result[$module->code] = $this->forModule($module, $fresh);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function forModule(Module $module, bool $fresh = false): array
    {
        if (! $module->hasDashboard()) {
            return $this->result(self::STATUS_NO_DASHBOARD, 'Modul ini belum menyediakan API ringkasan.');
        }

        if ($module->apiKey() === null) {
            return $this->result(self::STATUS_NO_KEY, sprintf('%s belum diisi di .env YOS (minimal 32 karakter).', $module->apiKeyEnvName()));
        }

        $cacheKey = 'yos:dashboard:'.$module->code;

        if ($fresh) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return [...$cached, 'cached' => true];
        }

        $result = $this->fetch($module);
        $ttl = $result['status'] === self::STATUS_OK
            ? max(10, (int) config('yos.dashboard.cache_seconds', 120))
            : self::FAILURE_CACHE_SECONDS;

        Cache::put($cacheKey, $result, $ttl);

        return [...$result, 'cached' => false];
    }

    public function forget(Module $module): void
    {
        Cache::forget('yos:dashboard:'.$module->code);
    }

    /**
     * @return array<string, mixed>
     */
    private function fetch(Module $module): array
    {
        $timeout = max(1, (int) config('yos.dashboard.timeout', 5));

        try {
            $response = Http::timeout($timeout)
                ->connectTimeout(min(3, $timeout))
                ->acceptJson()
                ->withHeaders([(string) config('yos.dashboard.header', 'X-Superapps-Key') => (string) $module->apiKey()])
                ->get((string) $module->dashboardUrl());
        } catch (ConnectionException) {
            return $this->failure($module, 'Modul tidak dapat dihubungi: server mati, alamat salah, atau terlalu lama membalas.');
        } catch (Throwable $e) {
            report($e);

            return $this->failure($module, 'Gagal memanggil API modul.');
        }

        if (! $response->successful()) {
            return $this->failure($module, $this->httpMessage($module, $response), $response->status());
        }

        $json = $response->json();
        $data = is_array($json) && is_array($json['data'] ?? null) ? $json['data'] : $json;

        if (! is_array($data)) {
            return $this->failure($module, 'Balasan modul bukan JSON yang valid.');
        }

        $kpis = $this->normalizer->normalize($module->code, $data);

        return $this->result(
            self::STATUS_OK,
            $kpis === [] ? 'Modul membalas, tetapi tidak ada angka yang bisa ditampilkan.' : null,
            $kpis,
            is_string($data['generated_at'] ?? null) ? $data['generated_at'] : null,
        );
    }

    private function httpMessage(Module $module, Response $response): string
    {
        return match ($response->status()) {
            401 => sprintf('Kunci API ditolak modul: %s di YOS harus sama dengan SUPERAPPS_API_KEY di modul.', $module->apiKeyEnvName()),
            403 => 'IP server YOS belum diizinkan di modul (SUPERAPPS_ALLOWED_IPS).',
            404 => 'Alamat API ringkasan tidak ditemukan di modul. Periksa "Path API ringkasan".',
            429 => 'Terlalu banyak permintaan ke modul. Coba lagi sebentar lagi.',
            503 => 'Kunci API belum dikonfigurasi di modul (SUPERAPPS_API_KEY kosong / kurang dari 32 karakter).',
            default => sprintf('Modul membalas dengan kode HTTP %d.', $response->status()),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function failure(Module $module, string $message, ?int $httpStatus = null): array
    {
        Log::warning('YOS dashboard: gagal mengambil ringkasan modul', [
            'module' => $module->code,
            'url' => $module->dashboardUrl(),
            'http_status' => $httpStatus,
            'message' => $message,
        ]);

        return $this->result(self::STATUS_ERROR, $message);
    }

    /**
     * @param  array<int, array<string, mixed>>  $kpis
     * @return array<string, mixed>
     */
    private function result(string $status, ?string $message = null, array $kpis = [], ?string $generatedAt = null): array
    {
        return [
            'status' => $status,
            'message' => $message,
            'kpis' => $kpis,
            'attention' => count(array_filter($kpis, fn (array $kpi): bool => $kpi['tone'] === 'red')),
            'generated_at' => $generatedAt,
            'fetched_at' => now()->toIso8601String(),
            'cached' => false,
        ];
    }
}
