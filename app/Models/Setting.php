<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value', 'group'])]
class Setting extends Model
{
    private const CACHE_KEY = 'app_settings_map';

    /** @var array<string, string|null>|null */
    private static ?array $memoryCache = null;

    public static function getValue(string $key, mixed $default = null): mixed
    {
        if (self::$memoryCache === null) {
            try {
                self::$memoryCache = Cache::remember(self::CACHE_KEY, now()->addHours(6), function (): array {
                    return static::query()->pluck('value', 'key')->all();
                });
            } catch (\Throwable) {
                return $default;
            }
        }

        return array_key_exists($key, self::$memoryCache) && self::$memoryCache[$key] !== null
            ? self::$memoryCache[$key]
            : $default;
    }

    public static function setValue(string $key, mixed $value, string $group = 'general'): self
    {
        $setting = static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value === null ? null : (string) $value,
                'group' => $group,
            ],
        );

        self::clearCache();

        return $setting;
    }

    public static function clearCache(): void
    {
        self::$memoryCache = null;
        Cache::forget(self::CACHE_KEY);
    }
}
