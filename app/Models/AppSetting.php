<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function read(string $key, ?string $default = null): ?string
    {
        if (!Schema::hasTable('app_settings')) {
            return $default;
        }

        $value = static::query()->whereKey($key)->value('value');

        return $value === null || $value === '' ? $default : $value;
    }

    public static function write(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function readSecret(string $key): ?string
    {
        $value = static::read($key);

        if ($value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function writeSecret(string $key, ?string $value): void
    {
        static::write($key, $value === null || $value === '' ? null : Crypt::encryptString($value));
    }
}
