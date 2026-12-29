<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

class Setting extends Model
{
    /**
     * Cache key holding every setting as an array.
     */
    private const CACHE_KEY = 'settings.all';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * Read a single setting with an optional default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return static::values()[$key] ?? $default;
    }

    /**
     * Persist a setting and bust the settings cache.
     */
    public static function set(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => json_encode($value)],
        );
    }

    /**
     * Overlay stored settings onto the config defaults (.env).
     */
    public static function applyToConfig(): void
    {
        try {
            $values = static::values();
        } catch (Throwable) {
            return; // Settings table not migrated yet (fresh install, tests).
        }

        $overrides = [];

        foreach ($values as $key => $value) {
            if (str_starts_with($key, 'company.') || str_starts_with($key, 'tax.')) {
                $overrides[$key] = $value;
            }
        }

        if ($overrides !== []) {
            config($overrides);
        }
    }

    /**
     * Every setting, decoded, memoized in the cache store.
     *
     * @return array<string, mixed>
     */
    public static function values(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            return static::query()
                ->pluck('value', 'key')
                ->map(fn (?string $value) => $value === null ? null : json_decode($value, true))
                ->all();
        });
    }
}
