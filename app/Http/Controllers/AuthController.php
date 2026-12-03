<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->homeRoute());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $username = trim((string)$request->input('username', ''));
        $password = (string)$request->input('password', '');

        if ($username === '' || $password === '') {
            return back()->withInput(['username' => $username])
                ->withErrors(['username' => 'Please enter your username and password.']);
        }

        $user = User::where('username', $username)->first();

        if ($user && Hash::check($password, (string)$user->password_hash)) {
            if (!$user->is_active) {
                return back()->withInput(['username' => $username])
                    ->withErrors(['username' => 'This account has been deactivated. Contact the Administrator.']);
            }

            Auth::login($user);
            $request->session()->regenerate();
            AuditLog::record('auth.login', $user->username);

            return redirect()->route($user->homeRoute());
        }

        AuditLog::record('auth.login_failed', $username);
        usleep(700000);

        return back()->withInput(['username' => $username])
            ->withErrors(['username' => 'Invalid username or password.']);
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            AuditLog::record('auth.logout');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $current = (string)$request->input('current_password', '');
        $next = (string)$request->input('new_password', '');
        $confirm = (string)$request->input('new_password_confirmation', '');

        if (!Hash::check($current, (string)$user->password_hash)) {
            return back()->with('err', 'Current password is incorrect.');
        }
        if (strlen($next) < 8) {
            return back()->with('err', 'New password must be at least 8 characters.');
        }
        if ($next !== $confirm) {
            return back()->with('err', 'New password confirmation does not match.');
        }

        $user->password_hash = Hash::make($next);
        $user->save();
        AuditLog::record('auth.password_change', $user->username);

        return back()->with('ok', 'Your password has been updated.');
    }
}
