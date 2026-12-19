<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class Settings
{
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key, $default);

        return filter_var($value, FILTER_VALIDATE_BOOL);
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (! Schema::hasTable('site_settings')) {
            return [];
        }

        return Cache::remember('site_settings', 300, function () {
            return SiteSetting::query()->pluck('value', 'key')->map(function ($value) {
                $decoded = json_decode((string) $value, true);

                return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
            })->all();
        });
    }

    public static function put(string $key, mixed $value, string $group = 'general'): void
    {
        $stored = is_array($value) ? json_encode($value) : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);

        SiteSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $stored, 'group' => $group],
        );

        Cache::forget('site_settings');
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function putMany(array $values, string $group = 'general'): void
    {
        foreach ($values as $key => $value) {
            self::put($key, $value, $group);
        }
    }
}
