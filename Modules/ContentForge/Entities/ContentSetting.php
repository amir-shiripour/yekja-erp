<?php

namespace Modules\ContentForge\Entities;

use App\Services\ThemeManager;
use App\Tenancy\TenantCache;
use Illuminate\Database\Eloquent\Model;

class ContentSetting extends Model
{
    protected $table = 'content_settings';
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'general' => [
            'posts_per_page' => 12,
            'default_theme_key' => 'content',
            'enable_comments' => 'true',
            'enable_tags' => 'true',
            'reading_time_wpm' => 200,
        ],
        'crm' => [
            'theme_key' => 'default',
            'enable_overrides' => 'true',
        ],
        'seo' => [
            'auto_generate_description' => 'true',
            'description_length' => 160,
            'auto_schema_markup' => 'true',
        ],
        'short_link' => [
            'enabled' => 'true',
            'prefix' => 's',
            'code_length' => 6,
        ],
        'editor' => [
            'default_editor' => 'tiptap',
            'enable_ai' => 'false',
        ]
    ];

    public static function getValue(string $key, $default = null)
    {
        try {
            return TenantCache::rememberForever("content_setting_{$key}", function () use ($key, $default) {
                $setting = self::where('key', $key)->first();
                if ($setting) {
                    return $setting->value;
                }

                $keys = explode('.', $key);
                $value = self::DEFAULTS;
                foreach ($keys as $k) {
                    if (!isset($value[$k])) {
                        return $default;
                    }
                    $value = $value[$k];
                }
                return $value;
            });
        } catch (\Throwable $e) {
            $keys = explode('.', $key);
            $value = self::DEFAULTS;
            foreach ($keys as $k) {
                if (!isset($value[$k])) {
                    return $default;
                }
                $value = $value[$k];
            }
            return $value;
        }
    }

    public static function setValue(string $key, $value)
    {
        $setting = self::updateOrCreate(['key' => $key], ['value' => $value]);
        TenantCache::forget("content_setting_{$key}");

        if (str_starts_with($key, 'crm.') || str_contains($key, 'theme')) {
            TenantCache::forget('active_crm_theme_key');
            TenantCache::forget('active_theme_entity_default');
            if (app()->bound(ThemeManager::class)) {
                app(ThemeManager::class)->clearCache();
            }
        }

        return $setting;
    }
}
