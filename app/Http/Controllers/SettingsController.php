<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\User;
use App\Support\Access;
use App\Support\GoogleLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $tabs = [
            'users.index' => ['users.manage'],
            'parties.index' => Access::actions('parties'),
            'vendors.index' => array_merge(Access::actions('vendors'), [
                'vendors.global_add',
                'vendors.global_edit',
                'vendors.global_update',
                'vendors.global_delete',
            ]),
            'items.index' => Access::actions('items'),
            'categories.index' => Access::actions('categories'),
        ];

        foreach ($tabs as $route => $abilities) {
            if ($user && $user->allowsAny($abilities)) {
                return redirect()->route($route);
            }
        }

        abort(403, 'Your role does not include any settings.');
    }

    public function login()
    {
        return view('settings.login', [
            'enabled' => AppSetting::read('google.enabled') === '1',
            'clientId' => GoogleLogin::clientId(),
            'hasSecret' => GoogleLogin::clientSecret() !== null,
            'domain' => AppSetting::read('google.domain'),
            'redirectUri' => GoogleLogin::redirectUri(),
            'members' => User::query()->where('has_login', true)->orderBy('name')->get(),
            'roles' => Access::roles(),
        ]);
    }

    public function updateLogin(Request $request)
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'client_id' => ['nullable', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:190', 'regex:/^@?[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/'],
        ], [
            'domain.regex' => 'Enter the domain only, for example yourcompany.com.',
        ]);

        $clientId = trim((string) ($data['client_id'] ?? ''));
        $secret = trim((string) ($data['client_secret'] ?? ''));
        $enabled = $request->boolean('enabled');

        if ($enabled && $clientId === '') {
            return back()->withInput($request->except('client_secret'))
                ->withErrors(['client_id' => 'Enter the Client ID to turn on Google sign-in.']);
        }

        if ($enabled && $secret === '' && GoogleLogin::clientSecret() === null) {
            return back()->withInput($request->except('client_secret'))
                ->withErrors(['client_secret' => 'Enter the Client secret to turn on Google sign-in.']);
        }

        AppSetting::write('google.enabled', $enabled ? '1' : '0');
        AppSetting::write('google.client_id', $clientId !== '' ? $clientId : null);
        AppSetting::write('google.domain', filled($data['domain'] ?? null) ? strtolower(ltrim(trim($data['domain']), '@')) : null);

        if ($secret !== '') {
            AppSetting::writeSecret('google.client_secret', $secret);
        }

        return redirect()->route('settings.login')->with('status', 'Sign-in settings saved.');
    }

    public function storeMember(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'role' => ['required', Rule::in(array_keys(Access::roles()))],
        ]);

        $email = strtolower(trim($data['email']));
        $domain = GoogleLogin::allowedDomain();

        if ($domain && !str_ends_with($email, '@'.$domain)) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Use an @'.$domain.' email.']);
        }

        $existing = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($existing) {
            $message = $existing->has_login
                ? 'This email can already sign in.'
                : 'This email is already on '.$existing->name.'. Open Team and turn Login on for them.';

            return back()->withInput()->withErrors(['email' => $message]);
        }

        User::query()->create([
            'name' => trim($data['name']),
            'email' => $email,
            'role' => $data['role'],
            'has_login' => true,
            'is_active' => true,
        ]);

        return redirect()
            ->route('settings.login')
            ->with('status', trim($data['name']).' can now sign in with Google.');
    }
}
