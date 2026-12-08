<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GlobalVendorSheetSync;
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

    public function sheets(Request $request)
    {
        if (!app()->environment('local') && !Auth::check()) {
            abort(403);
        }

        if (!GoogleLogin::enabled()) {
            return $this->fail('Google sign-in is not turned on.');
        }

        $state = Str::random(40);
        $redirectUri = app()->environment('local')
            ? $request->getSchemeAndHttpHost().$request->getBaseUrl().'/auth/google/callback'
            : route('auth.google.callback');
        $request->session()->put('google_oauth_state', $state);
        $request->session()->put('google_oauth_purpose', 'sheets');
        $request->session()->put('google_oauth_redirect', $redirectUri);

        return redirect()->away(GoogleLogin::sheetsAuthUrl($state, $redirectUri));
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

        if ((string) $request->session()->pull('google_oauth_purpose', 'login') === 'sheets') {
            try {
                GoogleLogin::storeSheetsRefreshToken(
                    (string) $request->query('code'),
                    (string) $request->session()->pull('google_oauth_redirect', GoogleLogin::redirectUri())
                );
            } catch (\RuntimeException $e) {
                return $this->fail($e->getMessage());
            }

            if ($request->session()->pull('google_oauth_sync_after')) {
                try {
                    $result = app(GlobalVendorSheetSync::class)->sync();

                    return redirect()
                        ->route('vendors.index', ['scope' => 'global'])
                        ->with('status', 'Google Sheet connected. '.$result['status']);
                } catch (\Throwable $e) {
                    return redirect()
                        ->route('vendors.index', ['scope' => 'global'])
                        ->withErrors(['sheet' => $e->getMessage()]);
                }
            }

            return redirect()->route('vendors.index', ['scope' => 'global']);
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

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    private function fail(string $message)
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
