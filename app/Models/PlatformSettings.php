<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PlatformSettings extends Model
{
    protected $table = 'platform_settings';
    protected $fillable = ['key', 'value'];

    /**
     * Get a platform setting value by key.
     */
    public static function get(string $key, $default = null)
    {
        $cached = Cache::get('platform_settings_' . $key);
        if ($cached !== null) {
            return $cached;
        }
        $setting = self::where('key', $key)->first();
        $value = $setting ? $setting->value : $default;
        Cache::put('platform_settings_' . $key, $value, 3600);
        return $value;
    }

    /**
     * Set a platform setting value by key.
     */
    public static function set(string $key, $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::put('platform_settings_' . $key, $value, 3600);
    }
}
