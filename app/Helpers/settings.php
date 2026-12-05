<?php

if (!function_exists('setting')) {
    /**
     * Get a setting value from the settings table.
     * All keys are cached for 1 hour to reduce DB queries.
     * Admin changes clear 'settings_all' cache automatically via SettingsController::save().
     */
    function setting(string $key, mixed $default = null): mixed
    {
        $settings = \Cache::remember('settings_all', 3600, function () {
            return \App\Models\Setting::pluck('value', 'key')->toArray();
        });

        $value = $settings[$key] ?? $default;

        // Type coercion for booleans stored as '0'/'1'
        if ($value === '0') return false;
        if ($value === '1') return true;

        return $value;
    }
}
