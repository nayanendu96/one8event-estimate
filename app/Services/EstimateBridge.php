<?php

namespace App\Services;

use App\Models\User;

class EstimateBridge
{
    public static function boot(): void
    {
        static $booted = false;

        if ($booted) {
            return;
        }

        require_once app_path('Legacy/db.php');
        require_once app_path('Legacy/auth.php');
        require_once app_path('Legacy/estimate_sanitize.php');

        $booted = true;
    }

    public static function actingAs(?User $user): void
    {
        self::boot();
        $GLOBALS['estimate_auth_user'] = $user?->username ?? '';
    }

    public static function connection(): ?\mysqli
    {
        self::boot();

        return estimate_db_connect();
    }

    public static function publicBasePath(): string
    {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/');

        if ($base === '/' || $base === '.' || $base === '') {
            return '';
        }

        return $base;
    }
}
