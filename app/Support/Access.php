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

        $legacy = self::legacyAbility($ability);

        if ($legacy !== null && isset($grants[$role][$legacy])) {
            return $grants[$role][$legacy];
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

    public static function actions(string $module): array
    {
        return [
            $module.'.view',
            $module.'.add',
            $module.'.edit',
            $module.'.update',
            $module.'.delete',
        ];
    }

    public static function any(?string $role, array $abilities): bool
    {
        foreach ($abilities as $ability) {
            if (self::allows($role, $ability)) {
                return true;
            }
        }

        return false;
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

    private static function legacyAbility(string $ability): ?string
    {
        $managed = [
            'items.view', 'items.add', 'items.edit', 'items.update', 'items.delete',
            'categories.view', 'categories.add', 'categories.edit', 'categories.update', 'categories.delete',
        ];

        if (in_array($ability, $managed, true)) {
            return 'items.manage';
        }

        foreach (['parties', 'vendors'] as $module) {
            if (str_starts_with($ability, $module.'.')) {
                return $module.'.manage';
            }
        }

        return null;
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
