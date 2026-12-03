<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private readonly SiteSettings $site) {}

    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectAfterAuth();
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        if (Auth::check()) {
            return $this->redirectAfterAuth();
        }

        $credentials = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');
        $authenticated = Auth::attempt([
            'username' => $credentials['login'],
            'password' => $credentials['password'],
        ], $remember) || Auth::attempt([
            'email' => $credentials['login'],
            'password' => $credentials['password'],
        ], $remember);

        if ($authenticated) {
            $request->session()->regenerate();

            /** @var User $user */
            $user = Auth::user();

            if (! $user->hasDashboardAccess()) {
                return redirect()->route('home')
                    ->with('success', 'Selamat datang! Silakan sampaikan aspirasi Anda.');
            }

            return redirect()->intended(route('admin.dashboard'))
                ->with('success', 'Selamat datang kembali di Portal '.$this->site->singkatan.'!');
        }

        return back()->withErrors([
            'login' => 'Username/Email atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput('login');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return $this->redirectAfterAuth();
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        if (Auth::check()) {
            return $this->redirectAfterAuth();
        }

        $validated = $request->validate([
            'username' => 'required|string|min:3|max:50|unique:users,username',
            'email' => 'required|string|email|max:100|unique:users,email',
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'terms' => 'accepted',
        ], [
            'username.unique' => 'Username ini sudah terdaftar.',
            'email.unique' => 'Email ini sudah digunakan.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'terms.accepted' => 'Anda harus menyetujui syarat & ketentuan.',
        ]);

        $user = User::create([
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => 'umum',
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')
            ->with('success', 'Akun berhasil dibuat. Silakan sampaikan aspirasi Anda!');
    }

    private function redirectAfterAuth()
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user instanceof User && $user->hasDashboardAccess()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('home');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar.');
    }
}
