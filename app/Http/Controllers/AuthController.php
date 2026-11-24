<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', [
            'stats' => [
                'books' => Book::count(),
                'categories' => Category::count(),
                'members' => User::where('role', '!=', User::ROLE_ADMIN)->count(),
            ],
        ]);
    }

    public function login(LoginRequest $request)
    {
        $key = Str::lower($request->username).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = User::where('username', $request->username)
            ->whereRaw('LOWER(email) = ?', [Str::lower($request->email)])
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'username' => 'Username, email, atau password tidak cocok.',
            ]);
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'username' => 'Akun Anda dinonaktifkan. Silakan hubungi administrator.',
            ]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        app(ActivityLogger::class)->log('auth.login', "{$user->username} masuk ke aplikasi.", $user, $user->id);

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang kembali, '.$user->name.'.');
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            app(ActivityLogger::class)->log('auth.logout', "{$user->username} keluar dari aplikasi.", $user, $user->id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dengan aman.');
    }
}
