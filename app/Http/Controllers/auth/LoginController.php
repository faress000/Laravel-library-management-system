<?php

namespace App\Http\Controllers\auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    /** Max failed attempts per username+IP before a lock-out (laravel-owasp-security: sec-authentication-rate-limiting). */
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    public function login(Request $request)
    {
        $request->validate([
            'username' => "required|string",
            'password' => "required|string",
        ]);

        $key = Str::lower($request->input('username')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return redirect()->back()->withErrors([
                'username' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->withInput($request->only('username'));
        }

        if (Auth::attempt($request->only('username', 'password'))) {
            RateLimiter::clear($key);
            // Prevent session fixation (OWASP A07).
            $request->session()->regenerate();

            return redirect()->intended('/dashboard');
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

        return redirect()->back()->withErrors(['username' => 'Invalid username or password'])->withInput($request->only('username'));
    }

    /**
     * Log the user out of the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
