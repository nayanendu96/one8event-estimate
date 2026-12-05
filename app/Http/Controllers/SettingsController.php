<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Support\GoogleLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SettingsController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $tabs = [
            'users.manage' => 'users.index',
            'parties.manage' => 'parties.index',
            'vendors.manage' => 'vendors.index',
            'items.manage' => 'items.index',
        ];

        foreach ($tabs as $permission => $route) {
            if ($user && $user->allows($permission)) {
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
}
