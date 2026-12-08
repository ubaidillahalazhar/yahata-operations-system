<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master karyawan YOS + hak buka modul.
 *
 * Ingat: akun di sini hanya "kunci pintu". Supaya bisa masuk ke modul, admin modul tetap harus
 * membuat akun lokal dengan NIK yang sama (modul menentukan role-nya sendiri).
 */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->with('modules:id,code')
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.mb_strtolower($search).'%';
                $query->where(fn ($w) => $w
                    ->whereRaw('LOWER(nik) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(username) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(department) LIKE ?', [$like]));
            })
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'nik' => $user->nik,
                'username' => $user->username,
                'name' => $user->name,
                'email' => $user->email,
                'department' => $user->department,
                'role' => $user->role,
                'status' => $user->status->value,
                'status_label' => $user->status->label(),
                'must_change_password' => $user->must_change_password,
                'modules' => $user->modules->pluck('code')->values(),
                'last_login_at' => $user->last_login_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'modules' => Module::query()->ordered()->get(['id', 'code', 'name', 'is_active']),
            'filters' => ['search' => $search],
            'currentUserId' => $request->user()->id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalize($request);

        $validated = $request->validate([
            ...$this->profileRules(),
            'nik' => User::nikRules(),
            'username' => User::usernameRules(),
            'password' => User::passwordRules(),
        ], $this->messages());

        DB::transaction(function () use ($validated): void {
            $user = User::query()->create([
                ...$this->profileData($validated),
                'nik' => $validated['nik'],
                'username' => $validated['username'],
                'status' => UserStatus::Active,
                'password' => $validated['password'],
                // Password dibuat admin → karyawan wajib menggantinya saat login pertama.
                'must_change_password' => true,
            ]);

            $user->modules()->sync($this->moduleIds($validated));
        });

        return back()->with('success', sprintf('Akun "%s" (NIK %s) berhasil dibuat.', $validated['name'], $validated['nik']));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->normalize($request);

        $validated = $request->validate([
            ...$this->profileRules($user->id),
            'nik' => User::nikRules($user->id),
            // Opsional saat ubah agar akun lama (sebelum ada username) tetap bisa disunting.
            'username' => User::usernameRules(required: false, ignoreId: $user->id),
        ], $this->messages());

        if ($user->isAdmin() && $validated['role'] !== User::ROLE_ADMIN && $this->isLastActiveAdmin($user)) {
            return back()->with('error', 'Role tidak bisa diubah: minimal harus ada 1 Admin YOS yang aktif.');
        }

        DB::transaction(function () use ($user, $validated): void {
            $user->update([
                ...$this->profileData($validated),
                'nik' => $validated['nik'],
                'username' => $validated['username'] ?? null,
            ]);
            $user->modules()->sync($this->moduleIds($validated));
        });

        return back()->with('success', sprintf('Akun "%s" berhasil diperbarui.', $user->name));
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate(['password' => User::passwordRules()], User::credentialMessages());

        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => true,
        ])->save();

        return back()->with('success', sprintf('Password "%s" direset. User wajib menggantinya saat login berikutnya.', $user->name));
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
        }

        if ($user->isActive() && $this->isLastActiveAdmin($user)) {
            return back()->with('error', 'Ditolak: minimal harus ada 1 Admin YOS yang aktif.');
        }

        $user->update(['status' => $user->isActive() ? UserStatus::Disabled : UserStatus::Active]);

        return back()->with('success', sprintf(
            'Akun "%s" sekarang %s.',
            $user->name,
            mb_strtolower($user->status->label()),
        ));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }

        if ($this->isLastActiveAdmin($user)) {
            return back()->with('error', 'Ditolak: minimal harus ada 1 Admin YOS yang aktif.');
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', sprintf('Akun "%s" berhasil dihapus.', $name));
    }

    private function isLastActiveAdmin(User $user): bool
    {
        return $user->isAdmin()
            && $user->isActive()
            && User::query()->where('role', User::ROLE_ADMIN)->where('status', UserStatus::Active)->count() <= 1;
    }

    private function normalize(Request $request): void
    {
        $request->merge([
            'nik' => User::normalizeNik($request->input('nik')),
            'username' => User::normalizeUsername($request->input('username')),
            'email' => filled($request->input('email')) ? mb_strtolower(trim((string) $request->input('email'))) : null,
            'department' => filled($request->input('department')) ? trim((string) $request->input('department')) : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function profileRules(?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($ignoreId)],
            'department' => ['nullable', 'string', 'max:100'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
            'modules' => ['array'],
            'modules.*' => ['integer', Rule::exists('modules', 'id')],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function profileData(array $validated): array
    {
        return [
            'name' => trim($validated['name']),
            'email' => $validated['email'] ?? null,
            'department' => $validated['department'] ?? null,
            'role' => $validated['role'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<int, int>
     */
    private function moduleIds(array $validated): array
    {
        return array_values(array_unique(array_map('intval', $validated['modules'] ?? [])));
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'role.required' => 'Role wajib dipilih.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar pada akun lain.',
            'modules.*.exists' => 'Modul yang dipilih tidak ditemukan.',
            ...User::credentialMessages(),
        ];
    }
}
