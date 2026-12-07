<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleServiceAccount
{
    public static function credentialsPath(): string
    {
        return storage_path('app/google-service-account.json');
    }

    public static function credentials(): array
    {
        $path = self::credentialsPath();

        if (!is_file($path)) {
            throw new RuntimeException('Google service account key is missing. Place it at storage/app/google-service-account.json.');
        }

        $json = json_decode((string) file_get_contents($path), true);

        if (!is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
            throw new RuntimeException('Google service account key is invalid.');
        }

        return $json;
    }

    public static function accessToken(array $scopes): string
    {
        $credentials = self::credentials();
        $now = time();
        $header = self::base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = self::base64UrlEncode(json_encode([
            'iss' => $credentials['client_email'],
            'scope' => implode(' ', $scopes),
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));
        $unsigned = $header.'.'.$claim;
        $signature = '';

        if (!openssl_sign($unsigned, $signature, $credentials['private_key'], 'sha256WithRSAEncryption')) {
            throw new RuntimeException('Could not sign the Google service account JWT.');
        }

        $jwt = $unsigned.'.'.self::base64UrlEncode($signature);
        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        if (!$response->successful() || !$response->json('access_token')) {
            throw new RuntimeException('Google token request failed: '.$response->body());
        }

        return (string) $response->json('access_token');
    }

    public static function spreadsheetId(): string
    {
        return (string) AppSetting::read(
            'vendors.sheet_spreadsheet_id',
            '1QpTmjlTB43Xjv2nA7P2Vf5ucn1i6JgNLMJOnKKoo2uQ'
        );
    }

    public static function sheetTitle(): string
    {
        return (string) AppSetting::read('vendors.sheet_title', 'Form responses 1');
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
