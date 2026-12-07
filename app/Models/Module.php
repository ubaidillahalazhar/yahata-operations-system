<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu sistem yang tergabung di YOS, mis. TOOLING (Control Stock Tooling).
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string $app_url
 * @property string $sso_path
 * @property string|null $dashboard_path
 * @property string $icon
 * @property string $color
 * @property int $sort_order
 * @property bool $is_active
 */
class Module extends Model
{
    use HasFactory;

    /** Ikon lucide-react yang boleh dipilih (nama sama dengan komponen di resources/js/lib/moduleIcons.js). */
    public const ICONS = ['LayoutGrid', 'Wrench', 'Factory', 'Cog', 'Activity', 'Gauge', 'ShieldCheck', 'HardHat', 'ClipboardCheck', 'Boxes'];

    /** Warna aksen kartu (harus sama dengan resources/js/lib/moduleIcons.js). */
    public const COLORS = ['blue', 'emerald', 'amber', 'red', 'violet', 'slate'];

    protected $fillable = [
        'code',
        'name',
        'description',
        'app_url',
        'sso_path',
        'dashboard_path',
        'icon',
        'color',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** Route model binding memakai kode (mis. /open/TOOLING), bukan id. */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(AccessLog::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    // ---------------------------------------------------------------- Kunci dari .env

    /** Nama variabel .env untuk kunci SSO modul ini, mis. SSO_SECRET_TOOLING. */
    public function ssoSecretEnvName(): string
    {
        return 'SSO_SECRET_'.$this->code;
    }

    public function apiKeyEnvName(): string
    {
        return 'API_KEY_'.$this->code;
    }

    public function ssoSecret(): ?string
    {
        $secret = config('yos.sso.secrets.'.$this->code);

        return is_string($secret) && strlen($secret) >= (int) config('yos.min_key_length', 32) ? $secret : null;
    }

    public function apiKey(): ?string
    {
        $key = config('yos.dashboard.api_keys.'.$this->code);

        return is_string($key) && strlen($key) >= (int) config('yos.min_key_length', 32) ? $key : null;
    }

    /** Tombol "Buka" bisa dipakai: modul aktif + kunci SSO terisi. */
    public function isSsoReady(): bool
    {
        return $this->is_active && $this->ssoSecret() !== null;
    }

    public function hasDashboard(): bool
    {
        return filled($this->dashboard_path);
    }

    // ---------------------------------------------------------------- URL

    public function baseUrl(): string
    {
        return rtrim($this->app_url, '/');
    }

    /**
     * Alamat tujuan browser setelah tiket dibuat, mis. http://localhost:8000/sso#tiket=xxx
     *
     * $embed = dibuka di dalam YOS (iframe) → tambah ?embed=1 sebelum #hash, agar modul
     * menyembunyikan sidebar & header miliknya sendiri.
     */
    public function launchUrl(string $tiket, bool $embed = false): string
    {
        $path = $this->sso_path ?: (string) config('yos.sso.default_path');

        if (! str_contains($path, '{tiket}')) {
            $path .= (str_contains($path, '#') ? '&' : '#').'tiket={tiket}';
        }

        if ($embed) {
            [$beforeHash, $hash] = array_pad(explode('#', $path, 2), 2, null);
            $path = $beforeHash.(str_contains($beforeHash, '?') ? '&' : '?').'embed=1'.($hash !== null ? '#'.$hash : '');
        }

        return $this->baseUrl().'/'.ltrim(str_replace('{tiket}', rawurlencode($tiket), $path), '/');
    }

    public function dashboardUrl(): ?string
    {
        return $this->hasDashboard() ? $this->baseUrl().'/'.ltrim((string) $this->dashboard_path, '/') : null;
    }

    public static function normalizeCode(?string $value): string
    {
        return strtoupper(trim((string) $value));
    }
}
