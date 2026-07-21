<?php

use App\Models\BusinessSetting;

if (!function_exists('get_setting')) {
    function get_setting($key, $default = null) {
        $setting = BusinessSetting::where('type', $key)->first();
        return $setting ? $setting->value : $default;
    }
}