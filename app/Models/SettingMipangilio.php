<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SettingMipangilio extends Model
{
    protected $table = 'system_settings_mipangilio';

    protected $fillable = [
        'setting_key',
        'setting_display_label',
        'setting_value',
        'field_type_context',
        'settings_category_group'
    ];
    
    /**
     * Helper method to dynamically fetch settings value strings anywhere across the application.
     */
    public static function getVal($key, $defaultFallback = null)
    {
        return self::where('setting_key', $key)->value('setting_value') ?? $defaultFallback;
    }
}

