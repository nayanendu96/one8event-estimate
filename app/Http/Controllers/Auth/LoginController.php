<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Apr1;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function show(Request $request)
    {
        if ($request->user()) {
            return redirect()->route('home');
        }

        return view('auth.login', ['googleEnabled' => \App\Support\GoogleLogin::enabled()]);
    }

    public function store(Request $request)
    {
        if (\App\Support\GoogleLogin::enabled()) {
            return redirect()
                ->route('login')
                ->withErrors(['google' => 'Sign in with your organization Google account.']);
        }

        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('username', $credentials['username'])->first();

        if (!$user || $user->has_login !== true || $user->is_active === false || !$user->password || !Apr1::check($credentials['password'], (string) $user->password)) {
            return back()
                ->withErrors(['username' => 'These credentials do not match our records.'])
                ->onlyInput('username');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
