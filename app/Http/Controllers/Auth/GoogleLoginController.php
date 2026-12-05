<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\GoogleLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class GoogleLoginController extends Controller
{
    public function redirect(Request $request)
    {
        if (!GoogleLogin::enabled()) {
            return $this->fail('Google sign-in is not turned on.');
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        return redirect()->away(GoogleLogin::authUrl($state));
    }

    public function callback(Request $request)
    {
        if (!GoogleLogin::enabled()) {
            return $this->fail('Google sign-in is not turned on.');
        }

        $expected = (string) $request->session()->pull('google_oauth_state', '');

        if ($expected === '' || !hash_equals($expected, (string) $request->query('state', ''))) {
            return $this->fail('Sign-in expired. Please try again.');
        }

        if ($request->query('error') || !$request->query('code')) {
            return $this->fail('Google sign-in was cancelled.');
        }

        try {
            $profile = GoogleLogin::profileFromCode((string) $request->query('code'));
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$profile['email']])
            ->first();

        if (
            !$user
            || $user->has_login !== true
            || $user->is_active === false
            || ($user->google_id && $user->google_id !== $profile['sub'])
        ) {
            return $this->fail('This email is not registered. Ask an admin to add you.');
        }

        if (!$user->google_id) {
            $user->google_id = $profile['sub'];
            $user->save();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    private function fail(string $message)
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
