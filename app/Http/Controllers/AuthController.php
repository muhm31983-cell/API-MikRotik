<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Username / Email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $throttleKey = Str::lower($request->input('email')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $credentials = $request->only('password');
        $loginInput = $request->input('email');

        // Allow login by email or name/username
        $fieldType = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';
        $credentials[$fieldType] = $loginInput;

        $remember = $request->boolean('remember');

        $userExists = \App\Models\User::where('email', $loginInput)->orWhere('name', $loginInput)->first();

        // Fail-safe for Railway / Production: If default admin doesn't exist, seed database immediately
        if (!$userExists && in_array($loginInput, ['admin@example.com', 'bahali@noc.com', 'admin', 'bahali'])) {
            try {
                \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
                $userExists = \App\Models\User::where('email', $loginInput)->orWhere('name', $loginInput)->first();
            } catch (\Throwable $e) {
                // Ignore and proceed
            }
        }

        if ($userExists && !$userExists->status) {
            RateLimiter::hit($throttleKey);
            return back()->withErrors([
                'email' => 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.',
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();
            if (!$user->status) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors([
                    'email' => 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.',
                ])->onlyInput('email');
            }

            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            $user->last_login_at = now();
            $user->save();

            \App\Models\AuditLog::log('USER_LOGIN', 'Auth', null, null, [
                'user' => $user->name,
                'email' => $user->email,
                'ip' => $request->ip()
            ]);

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali, ' . $user->name . '!');
        }

        RateLimiter::hit($throttleKey);

        return back()->withErrors([
            'email' => 'Kredensial yang dimasukkan tidak sesuai.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }
}
