<?php

namespace FieldFlow\Services;

defined('ABSPATH') || exit;

final class SettingsService
{
    public const OPTION_NAME = 'fieldflow_settings';

    public static function defaults(): array
    {
        return [
            'business_name' => get_bloginfo('name'),
            'business_email' => get_option('admin_email'),
            'business_phone' => '',
            'business_address' => '',
            'booking_prefix' => 'FF',
            'currency_code' => 'PKR',
            'admin_notification_email' => get_option('admin_email'),
            'notifications_enabled' => 1,
            'timezone' => wp_timezone_string() ?: 'UTC',
            'date_format' => 'Y-m-d',
        ];
    }

    public static function all(): array
    {
        $saved = get_option(self::OPTION_NAME, []);

        return wp_parse_args(
            is_array($saved) ? $saved : [],
            self::defaults()
        );
    }

    public static function get(string $key)
    {
        $settings = self::all();

        return $settings[$key] ?? null;
    }
}
