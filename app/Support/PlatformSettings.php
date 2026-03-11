<?php

namespace App\Support;

use App\Models\PlatformSetting;

class PlatformSettings
{
    public static function get(string $key, ?string $default = null): ?string
    {
        return PlatformSetting::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        PlatformSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }
}
