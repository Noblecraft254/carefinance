<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/** Role permission checks. One source of truth for the menu and for route protection. */
class Perm
{
    private static array $allowed = [];
    private static array $roles = [];

    public static function items(): array
    {
        return config('permissions.items', []);
    }

    public static function role($user): ?object
    {
        $id = $user?->role_id ?? null;
        if (! $id) return null;

        return self::$roles[$id] ??= DB::table('roles')->find($id);
    }

    public static function isAdmin($user): bool
    {
        return (bool) (self::role($user)?->is_admin);
    }

    public static function allowedKeys($user): array
    {
        $role = self::role($user);
        if (! $role) return [];

        return self::$allowed[$role->id] ??= DB::table('role_permissions')->where('role_id', $role->id)->where('allowed', 1)->pluck('permission')->all();
    }

    public static function forget(): void
    {
        self::$allowed = self::$roles = [];
    }

    /** The permission key governing a route name (and {slug} for the setup lists), or null if unmapped. */
    public static function keyFor(string $name, ?string $slug = null): ?string
    {
        foreach (self::items() as $key => $def) {
            foreach ($def['routes'] as $p) {
                if (is_array($p)) {
                    if (Str::is($p[0], $name) && $slug !== null && $slug === ($p['slug'] ?? null)) return $key;
                } elseif (Str::is($p, $name)) {
                    return $key;
                }
            }
        }

        return null;
    }

    public static function canRoute($user, string $name, ?string $slug = null): bool
    {
        if (! $user) return false;
        foreach (config('permissions.open', []) as $p) {
            if (Str::is($p, $name)) return true;
        }
        if (self::isAdmin($user)) return true;
        $key = self::keyFor($name, $slug);

        return $key !== null && in_array($key, self::allowedKeys($user), true);
    }

    public static function can($user, string $key): bool
    {
        return $user && (self::isAdmin($user) || in_array($key, self::allowedKeys($user), true));
    }

    /** First screen this user may open (used when the dashboard is not allowed). */
    public static function home($user): ?string
    {
        foreach (array_keys(self::items()) as $key) {
            if ($key !== 'dashboard' && Route::has($key) && self::canRoute($user, $key)) return route($key);
        }

        return null;
    }

    /** After new menu items are added: gives every role a row for each new key (predefined roles get their starting value, others 0). */
    public static function syncNewPermissions(): void
    {
        $all = array_keys(self::items());
        $defaults = config('permissions.roles', []);
        foreach (DB::table('roles')->get() as $role) {
            $have = DB::table('role_permissions')->where('role_id', $role->id)->pluck('permission')->all();
            $def = $defaults[$role->name] ?? null;
            $keys = ! $def ? [] : ($def['keys'] === '*' ? array_diff($all, $def['except'] ?? []) : $def['keys']);
            $rows = [];
            foreach (array_diff($all, $have) as $k) {
                $rows[] = ['role_id' => $role->id, 'permission' => $k, 'allowed' => ($role->is_admin || in_array($k, $keys, true)) ? 1 : 0];
            }
            if ($rows) DB::table('role_permissions')->insert($rows);
        }
    }

    /** Creates the six starting roles and their permissions once. Safe to run again. */
    public static function seedDefaults(): void
    {
        $all = array_keys(self::items());
        foreach (config('permissions.roles', []) as $name => $def) {
            $role = DB::table('roles')->where('name', $name)->first();
            $id = $role?->id ?? DB::table('roles')->insertGetId([
                'name' => $name, 'description' => $def['description'] ?? null, 'is_admin' => ! empty($def['admin']), 'is_system' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if (DB::table('role_permissions')->where('role_id', $id)->exists()) continue;

            $keys = $def['keys'] === '*' ? array_values(array_diff($all, $def['except'] ?? [])) : $def['keys'];
            DB::table('role_permissions')->insert(array_map(fn ($k) => ['role_id' => $id, 'permission' => $k, 'allowed' => in_array($k, $keys, true) ? 1 : 0], $all));
        }
    }
}
