<?php

namespace App\Support;

use App\Models\AccessGrant;
use Illuminate\Support\Facades\Schema;

class Access
{
    private static ?array $grants = null;

    public static function roles(): array
    {
        return config('access.roles', []);
    }

    public static function modules(): array
    {
        return config('access.modules', []);
    }

    public static function allows(?string $role, string $ability): bool
    {
        if ($role === null || !str_contains($ability, '.')) {
            return false;
        }

        $grants = self::grants();

        if (isset($grants[$role][$ability])) {
            return $grants[$role][$ability];
        }

        [$module, $name] = explode('.', $ability, 2);
        $roles = config('access.modules.'.$module.'.abilities.'.$name.'.roles', []);

        return (bool) ($roles[$role] ?? false);
    }

    public static function replace(array $submitted): void
    {
        foreach (self::roles() as $role => $label) {
            foreach (self::modules() as $moduleKey => $module) {
                foreach ($module['abilities'] as $abilityKey => $ability) {
                    $key = $moduleKey.'.'.$abilityKey;
                    $allowed = filter_var($submitted[$role][$key] ?? false, FILTER_VALIDATE_BOOLEAN);

                    AccessGrant::query()->updateOrCreate(
                        ['role' => $role, 'ability' => $key],
                        ['allowed' => $allowed]
                    );
                }
            }
        }

        self::$grants = null;
    }

    public static function forRole(string $role): array
    {
        $granted = [];
        $denied = [];

        foreach (self::modules() as $moduleKey => $module) {
            foreach ($module['abilities'] as $abilityKey => $ability) {
                $row = [
                    'module' => $module['label'] ?? $moduleKey,
                    'label' => $ability['label'] ?? $abilityKey,
                    'key' => $moduleKey.'.'.$abilityKey,
                ];

                if (self::allows($role, $row['key'])) {
                    $granted[] = $row;
                } else {
                    $denied[] = $row;
                }
            }
        }

        return [
            'granted' => $granted,
            'denied' => $denied,
        ];
    }

    private static function grants(): array
    {
        if (self::$grants !== null) {
            return self::$grants;
        }

        self::$grants = [];

        if (!Schema::hasTable('access_grants')) {
            return self::$grants;
        }

        foreach (AccessGrant::query()->get(['role', 'ability', 'allowed']) as $grant) {
            self::$grants[$grant->role][$grant->ability] = (bool) $grant->allowed;
        }

        return self::$grants;
    }
}
