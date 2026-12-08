<?php

namespace App\Http\Controllers;

use App\Enums\AccessEvent;
use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    /** Salah password sebanyak ini → login dikunci selama LOCKOUT_SECONDS. */
    public const MAX_ATTEMPTS = 5;

    public const LOCKOUT_SECONDS = 300;

    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'NIK / username wajib diisi.',
            'login.max' => 'NIK / username maksimal 50 karakter.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $login = trim($validated['login']);
        $throttleKey = 'login:'.Str::transliterate(mb_strtolower($login)).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

            throw ValidationException::withMessages([
                'login' => sprintf('Terlalu banyak percobaan gagal. Coba lagi dalam %d menit.', max(1, $minutes)),
            ]);
        }

        $user = User::findForLogin($login);

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);
            AccessLog::record(AccessEvent::LoginFailed, $request, $user, nik: $user?->nik ?? mb_substr($login, 0, 30));

            return back()
                ->withErrors(['login' => 'NIK/username atau password tidak sesuai.'])
                ->onlyInput('login');
        }

        RateLimiter::clear($throttleKey);

        // Status dicek setelah password benar → tidak membocorkan NIK/username mana yang terdaftar.
        if (! $user->isActive()) {
            AccessLog::record(AccessEvent::LoginFailed, $request, $user, note: 'Akun nonaktif');

            return back()
                ->withErrors(['login' => 'Akun Anda dinonaktifkan admin. Silakan hubungi admin YOS.'])
                ->onlyInput('login');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        AccessLog::record(AccessEvent::Login, $request, $user);

        if ($user->must_change_password) {
            return to_route('account.password.edit')
                ->with('success', sprintf('Halo %s, silakan ganti password sementara Anda terlebih dahulu.', $user->name));
        }

        return redirect()->intended(route('home'))
            ->with('success', sprintf('Selamat datang, %s.', $user->name));
    }

    public function editPassword(Request $request): Response
    {
        return Inertia::render('Auth/ChangePassword', [
            'forced' => (bool) $request->user()->must_change_password,
        ]);
    }

    /**
     * Ganti password oleh user sendiri. Wajib memasukkan password lama / sementara.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current' => ['required', 'string'],
            'password' => [...User::passwordRules(), 'different:current'],
        ], [
            'current.required' => 'Password lama wajib diisi.',
            'password.different' => 'Password baru harus berbeda dari yang lama.',
            ...User::credentialMessages(),
        ]);

        if (! Hash::check($validated['current'], $user->password)) {
            throw ValidationException::withMessages(['current' => 'Password lama tidak sesuai.']);
        }

        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        return to_route('home')->with('success', 'Password berhasil diganti.');
    }

    public function logout(Request $request): RedirectResponse
    {
        AccessLog::record(AccessEvent::Logout, $request, $request->user());

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('success', 'Anda telah keluar dari YOS.');
    }
}
