<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function __construct()
    {
        $this->middleware('throttle:5,1')->only('login');
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt(array_merge($credentials, ['is_active' => true]), $request->boolean('remember'))) {
            $request->session()->regenerate();

            try {
                app(AuditLogger::class)->event('login', $request->user(), 'Signed in');
            } catch (\Throwable) {
                // Audit must never block authentication.
            }

            $user = $request->user();
            if ($user && $user->role === User::ROLE_CLIENT) {
                // A client who was bounced to login from a staff-only page should
                // not be sent back there after signing in.
                $intended = $request->session()->get('url.intended');
                $path = is_string($intended) ? (parse_url($intended, PHP_URL_PATH) ?: '/') : null;
                if ($path !== null && ! str_starts_with($path, '/portal')) {
                    $request->session()->forget('url.intended');
                }

                return redirect()->intended(route('portal.dashboard'));
            }

            if ($user && $user->role === User::ROLE_CAPTAIN) {
                // The staff dashboard is secretary-only; send captains to reports.
                $intended = $request->session()->get('url.intended');
                $path = is_string($intended) ? (parse_url($intended, PHP_URL_PATH) ?: '/') : null;
                if ($path !== null && rtrim($path, '/') === '/dashboard') {
                    $request->session()->forget('url.intended');
                }

                return redirect()->intended(route('reports.index'));
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records or your account is inactive.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            try {
                app(AuditLogger::class)->event('logout', $user, 'Signed out');
            } catch (\Throwable) {
                // Audit must never block logout.
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

}
