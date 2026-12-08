<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Http;

class GoogleLogin
{
    public const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    public const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public static function enabled(): bool
    {
        return AppSetting::read('google.enabled') === '1' && self::clientId() !== null && self::clientSecret() !== null;
    }

    public static function clientId(): ?string
    {
        return AppSetting::read('google.client_id');
    }

    public static function clientSecret(): ?string
    {
        return AppSetting::readSecret('google.client_secret');
    }

    public static function allowedDomain(): ?string
    {
        $domain = AppSetting::read('google.domain');

        return $domain ? strtolower(ltrim(trim($domain), '@')) : null;
    }

    public static function redirectUri(): string
    {
        return route('auth.google.callback');
    }

    public static function authUrl(string $state): string
    {
        $params = [
            'client_id' => self::clientId(),
            'redirect_uri' => self::redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ];

        if ($domain = self::allowedDomain()) {
            $params['hd'] = $domain;
        }

        return self::AUTH_URL.'?'.http_build_query($params);
    }

    public static function sheetsTokenPath(): string
    {
        return storage_path('app/google-sheets-oauth.json');
    }

    public static function hasSheetsToken(): bool
    {
        return is_file(self::sheetsTokenPath());
    }

    public static function sheetsAuthUrl(string $state, string $redirectUri): string
    {
        $params = [
            'client_id' => self::clientId(),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/spreadsheets.readonly',
            'state' => $state,
            'access_type' => 'offline',
            'prompt' => 'consent',
        ];

        if ($domain = self::allowedDomain()) {
            $params['hd'] = $domain;
        }

        return self::AUTH_URL.'?'.http_build_query($params);
    }

    public static function storeSheetsRefreshToken(string $code, string $redirectUri): void
    {
        $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => self::clientId(),
            'client_secret' => self::clientSecret(),
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        $refresh = $token->json('refresh_token');

        if (!$token->ok() || !is_string($refresh) || $refresh === '') {
            throw new \RuntimeException('Google did not return a Sheet access token. Try connecting again.');
        }

        $path = self::sheetsTokenPath();
        $written = file_put_contents($path, json_encode(['refresh_token' => $refresh]));

        if ($written === false) {
            throw new \RuntimeException('Could not store the Google Sheet token.');
        }
    }

    public static function sheetsAccessToken(): string
    {
        $path = self::sheetsTokenPath();
        $stored = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $refresh = is_array($stored) ? ($stored['refresh_token'] ?? null) : null;

        if (!is_string($refresh) || $refresh === '') {
            throw new \RuntimeException('Google Sheet is not connected. Open /auth/google/sheets while signed in to the account that owns the form.');
        }

        $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
            'client_id' => self::clientId(),
            'client_secret' => self::clientSecret(),
            'refresh_token' => $refresh,
            'grant_type' => 'refresh_token',
        ]);

        $access = $token->json('access_token');

        if (!$token->ok() || !is_string($access) || $access === '') {
            throw new \RuntimeException('Google Sheet access expired. Open /auth/google/sheets to connect again.');
        }

        return $access;
    }

    /**
     * Exchange the authorization code and return the verified Google profile
     * (sub, email, name) or throw a RuntimeException with a user-safe message.
     */
    public static function profileFromCode(string $code): array
    {
        $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => self::clientId(),
            'client_secret' => self::clientSecret(),
            'redirect_uri' => self::redirectUri(),
            'grant_type' => 'authorization_code',
        ]);

        if (!$token->ok() || !$token->json('access_token')) {
            throw new \RuntimeException('Google sign-in failed. Please try again.');
        }

        $info = Http::withToken($token->json('access_token'))->timeout(15)->get(self::USERINFO_URL);

        if (!$info->ok() || !$info->json('email') || !$info->json('sub')) {
            throw new \RuntimeException('Could not read your Google account. Please try again.');
        }

        $email = strtolower((string) $info->json('email'));

        if ($info->json('email_verified') !== true) {
            throw new \RuntimeException('Your Google email is not verified.');
        }

        if (($domain = self::allowedDomain()) && !str_ends_with($email, '@'.$domain)) {
            throw new \RuntimeException('Use your '.$domain.' account to sign in.');
        }

        return [
            'sub' => (string) $info->json('sub'),
            'email' => $email,
            'name' => (string) $info->json('name', ''),
        ];
    }
}
