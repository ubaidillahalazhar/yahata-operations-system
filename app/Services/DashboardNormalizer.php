<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Mengubah JSON "jendela" dari tiap modul menjadi daftar kartu KPI yang seragam:
 *   [ ['key' => ..., 'label' => ..., 'value' => ..., 'tone' => ..., 'hint' => ...], ... ]
 *
 * Urutan pengenalan format:
 * 1. Format standar YOS → `data.kpis` berisi daftar {label, value, tone?, hint?}.
 *    Disarankan untuk modul baru (Machine Activity, Safety Patrol): YOS tidak perlu diubah.
 * 2. Format khusus yang sudah ada (Control Stock Tooling → kode TOOLING).
 * 3. Format lain → semua angka diambil otomatis dengan label dari nama field.
 */
class DashboardNormalizer
{
    public const TONES = ['blue', 'red', 'amber', 'emerald', 'slate'];

    public const MAX_KPIS = 8;

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array{key: string, label: string, value: int|float|string, tone: string, hint: string|null}>
     */
    public function normalize(string $code, array $data): array
    {
        if (isset($data['kpis']) && is_array($data['kpis']) && array_is_list($data['kpis'])) {
            return $this->fromStandard($data['kpis']);
        }

        if ($code === 'TOOLING' && isset($data['stock']) && is_array($data['stock'])) {
            return $this->fromTooling($data);
        }

        return $this->fromAnything($data);
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, array{key: string, label: string, value: int|float|string, tone: string, hint: string|null}>
     */
    private function fromStandard(array $items): array
    {
        $kpis = [];

        foreach ($items as $index => $item) {
            if (! is_array($item) || ! is_string($item['label'] ?? null) || ! $this->isDisplayable($item['value'] ?? null)) {
                continue;
            }

            $tone = in_array($item['tone'] ?? null, self::TONES, true) ? $item['tone'] : 'slate';

            $kpis[] = $this->kpi(
                is_string($item['key'] ?? null) ? $item['key'] : 'kpi_'.$index,
                $item['label'],
                $item['value'],
                $tone,
                is_string($item['hint'] ?? null) ? $item['hint'] : null,
            );
        }

        return array_slice($kpis, 0, self::MAX_KPIS);
    }

    /**
     * Control Stock Tooling — GET /api/v1/superapps/dashboard (lihat docs/SUPERAPPS.md di repo tooling).
     *
     * @param  array<string, mixed>  $data
     * @return array<int, array{key: string, label: string, value: int|float|string, tone: string, hint: string|null}>
     */
    private function fromTooling(array $data): array
    {
        $n = fn (string $path): int => (int) Arr::get($data, $path, 0);
        $alert = fn (int $value, string $tone = 'red'): string => $value > 0 ? $tone : 'emerald';

        $order = $n('stock.order');
        $empty = $n('stock.empty');
        $urgent = $n('life.urgent');
        $lifeRed = $n('life.red');
        $review = $n('damage_reports.needs_review');

        return [
            $this->kpi('total_items', 'Item tooling', $n('total_items'), 'slate', sprintf('%d aman (SECURE)', $n('stock.secure'))),
            $this->kpi('stock_order', 'Perlu order', $order, $alert($order), sprintf('Kurang %d pcs menuju Min Stock', $n('stock.shortage_qty'))),
            $this->kpi('stock_empty', 'Stok kosong', $empty, $alert($empty)),
            $this->kpi('life_urgent', 'Urgent', $urgent, $alert($urgent), 'Life ≥ 80% dan stok ORDER'),
            $this->kpi('life_red', 'Life ≥ 80%', $lifeRed, $alert($lifeRed, 'amber'), sprintf('%d tool di 50–79%%', $n('life.yellow'))),
            $this->kpi('damage_today', 'Laporan kerusakan hari ini', $n('damage_reports.today'), 'blue', sprintf('%d bulan ini', $n('damage_reports.this_month'))),
            $this->kpi('damage_review', 'Menunggu tinjauan', $review, $alert($review, 'amber'), 'Laporan kerusakan'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array{key: string, label: string, value: int|float|string, tone: string, hint: string|null}>
     */
    private function fromAnything(array $data): array
    {
        $kpis = [];

        foreach (Arr::dot($data) as $path => $value) {
            $path = (string) $path;

            if (! is_int($value) && ! is_float($value)) {
                continue;
            }

            $last = Str::afterLast($path, '.');

            if ($last === 'id' || str_ends_with($last, '_id') || substr_count($path, '.') > 2) {
                continue;
            }

            $label = collect(explode('.', $path))->map(fn (string $part): string => Str::headline($part))->implode(' · ');
            $kpis[] = $this->kpi(Str::slug($path, '_'), $label, $value, 'slate');

            if (count($kpis) >= self::MAX_KPIS) {
                break;
            }
        }

        return $kpis;
    }

    private function isDisplayable(mixed $value): bool
    {
        return is_int($value) || is_float($value) || (is_string($value) && mb_strlen($value) <= 30);
    }

    /**
     * @return array{key: string, label: string, value: int|float|string, tone: string, hint: string|null}
     */
    private function kpi(string $key, string $label, int|float|string $value, string $tone, ?string $hint = null): array
    {
        return [
            'key' => $key,
            'label' => mb_substr($label, 0, 60),
            'value' => $value,
            'tone' => $tone,
            'hint' => $hint !== null ? mb_substr($hint, 0, 80) : null,
        ];
    }
}
