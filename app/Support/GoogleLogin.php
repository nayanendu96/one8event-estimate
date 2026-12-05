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
