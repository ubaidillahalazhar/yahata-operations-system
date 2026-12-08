<?php

namespace App\Models;

use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Akun karyawan YOS. Login: NIK atau username + password.
 *
 * YOS menentukan BOLEH masuk ke modul mana (module_user). Modul sendiri tetap menentukan
 * JADI APA (role) lewat akun lokalnya yang NIK-nya sama.
 *
 * @property int $id
 * @property string $nik
 * @property string|null $username
 * @property string $name
 * @property string|null $email
 * @property string|null $department
 * @property string $role
 * @property UserStatus $status
 * @property bool $must_change_password
 * @property Carbon|null $last_login_at
 * @property-read Collection<int, Module> $modules
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_USER = 'user';

    protected $fillable = [
        'nik',
        'username',
        'name',
        'email',
        'department',
        'role',
        'status',
        'password',
        'must_change_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => UserStatus::class,
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /**
     * Modul aktif yang boleh dibuka user ini, urut tampilan. Admin: semua modul aktif.
     *
     * @return Collection<int, Module>
     */
    public function accessibleModules(): Collection
    {
        $query = Module::query()->active()->ordered();

        if (! $this->isAdmin()) {
            $query->whereHas('users', fn ($users) => $users->whereKey($this->getKey()));
        }

        return $query->get();
    }

    public function canOpen(Module $module): bool
    {
        return $module->is_active
            && ($this->isAdmin() || $this->modules()->whereKey($module->getKey())->exists());
    }

    /**
     * NIK: angka/huruf/titik/strip, maksimal 30 karakter (aturan sama dengan kolom nik di modul).
     *
     * @return array<int, mixed>
     */
    public static function nikRules(?int $ignoreId = null): array
    {
        return [
            'required', 'string', 'max:30', 'regex:/^[0-9A-Za-z.\-]+$/',
            Rule::unique('users', 'nik')->ignore($ignoreId),
            // NIK tidak boleh sama dengan username akun lain → login tidak ambigu.
            Rule::unique('users', 'username')->ignore($ignoreId),
        ];
    }

    /**
     * Username: diawali huruf, lalu huruf kecil/angka/titik/garis bawah/strip, 3–50 karakter.
     * Wajib diawali huruf agar tidak tertukar dengan NIK (umumnya angka).
     *
     * @return array<int, mixed>
     */
    public static function usernameRules(bool $required = true, ?int $ignoreId = null): array
    {
        return [
            $required ? 'required' : 'nullable', 'string', 'min:3', 'max:50', 'regex:/^[a-z][a-z0-9._\-]*$/',
            Rule::unique('users', 'username')->ignore($ignoreId),
            Rule::unique('users', 'nik')->ignore($ignoreId),
        ];
    }

    /**
     * Cari akun dari isian login: NIK (persis) lebih dulu, lalu username (tanpa beda huruf besar/kecil).
     */
    public static function findForLogin(string $login): ?self
    {
        return self::query()->where('nik', $login)->first()
            ?? self::query()->where('username', mb_strtolower($login))->first();
    }

    /** @return array<int, string> */
    public static function passwordRules(): array
    {
        return ['required', 'string', 'min:8', 'confirmed'];
    }

    /** @return array<string, string> */
    public static function credentialMessages(): array
    {
        return [
            'nik.required' => 'NIK wajib diisi.',
            'nik.max' => 'NIK maksimal 30 karakter.',
            'nik.regex' => 'NIK hanya boleh berisi angka/huruf (boleh titik atau strip).',
            'nik.unique' => 'NIK ini sudah terdaftar pada akun lain.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.regex' => 'Username harus diawali huruf, hanya huruf kecil/angka/titik/garis bawah/strip.',
            'username.unique' => 'Username ini sudah dipakai akun lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ];
    }

    public static function normalizeNik(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    public static function normalizeUsername(?string $value): ?string
    {
        $value = mb_strtolower(trim((string) $value));

        return $value === '' ? null : $value;
    }
}
