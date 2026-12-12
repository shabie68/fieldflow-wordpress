<?php

namespace FieldFlow\Admin;

defined('ABSPATH') || exit;

use FieldFlow\Services\SettingsService;

final class SettingsPage
{
    private const PAGE_SLUG = 'fieldflow-settings';

    public function register(): void
    {
        add_submenu_page(
            'fieldflow',
            'FieldFlow Settings',
            'Settings',
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'render']
        );
    }

    public function registerSettings(): void
    {
        register_setting(
            'fieldflow_settings_group',
            SettingsService::OPTION_NAME,
            [
                'type' => 'array',
                'sanitize_callback' => [$this, 'sanitize'],
                'default' => SettingsService::defaults(),
            ]
        );
    }

    public function sanitize($input): array
    {
        $input = is_array($input) ? $input : [];
        $defaults = SettingsService::defaults();

        $currencies = ['PKR', 'USD', 'EUR', 'GBP', 'AED', 'CAD', 'AUD'];
        $currency = strtoupper(sanitize_text_field($input['currency_code'] ?? ''));

        $prefix = strtoupper(
            sanitize_text_field($input['booking_prefix'] ?? 'FF')
        );
        $prefix = preg_replace('/[^A-Z0-9]/', '', $prefix);

        $timezone = sanitize_text_field($input['timezone'] ?? '');
        $valid_timezones = timezone_identifiers_list();

        if (!in_array($timezone, $valid_timezones, true)) {
            $timezone = $defaults['timezone'];
        }

        $date_format = sanitize_text_field($input['date_format'] ?? 'Y-m-d');
        $valid_date_formats = ['Y-m-d', 'd/m/Y', 'm/d/Y', 'd-m-Y'];

        if (!in_array($date_format, $valid_date_formats, true)) {
            $date_format = 'Y-m-d';
        }

        $business_email = sanitize_email($input['business_email'] ?? '');
        $admin_email = sanitize_email($input['admin_notification_email'] ?? '');

        return [
            'business_name' => sanitize_text_field(
                $input['business_name'] ?? ''
            ),
            'business_email' => is_email($business_email)
                ? $business_email
                : $defaults['business_email'],
            'business_phone' => sanitize_text_field(
                $input['business_phone'] ?? ''
            ),
            'business_address' => sanitize_textarea_field(
                $input['business_address'] ?? ''
            ),
            'booking_prefix' => substr($prefix ?: 'FF', 0, 12),
            'currency_code' => in_array($currency, $currencies, true)
                ? $currency
                : 'PKR',
            'admin_notification_email' => is_email($admin_email)
                ? $admin_email
                : $defaults['admin_notification_email'],
            'notifications_enabled' => !empty($input['notifications_enabled'])
                ? 1
                : 0,
            'timezone' => $timezone,
            'date_format' => $date_format,
        ];
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.'));
        }

        $settings = SettingsService::all();
        ?>
        <div class="wrap">
            <h1>FieldFlow Settings</h1>

            <form method="post" action="options.php">
                <?php settings_fields('fieldflow_settings_group'); ?>

                <h2>Business Information</h2>
                <table class="form-table">
                    <?php
                    $this->textField(
                        'business_name',
                        'Business Name',
                        $settings
                    );
                    $this->emailField(
                        'business_email',
                        'Business Email',
                        $settings
                    );
                    $this->textField(
                        'business_phone',
                        'Business Phone',
                        $settings
                    );
                    ?>
                    <tr>
                        <th scope="row">
                            <label for="business_address">Business Address</label>
                        </th>
                        <td>
                            <textarea
                                id="business_address"
                                name="<?php echo esc_attr(SettingsService::OPTION_NAME); ?>[business_address]"
                                rows="3"
                                class="large-text"
                            ><?php echo esc_textarea($settings['business_address']); ?></textarea>
                        </td>
                    </tr>
                </table>

                <h2>Booking Settings</h2>
                <table class="form-table">
                    <?php
                    $this->textField(
                        'booking_prefix',
                        'Booking Number Prefix',
                        $settings
                    );
                    ?>
                    <tr>
                        <th scope="row">
                            <label for="currency_code">Default Currency</label>
                        </th>
                        <td>
                            <select
                                id="currency_code"
                                name="<?php echo esc_attr(SettingsService::OPTION_NAME); ?>[currency_code]"
                            >
                                <?php foreach (['PKR', 'USD', 'EUR', 'GBP', 'AED', 'CAD', 'AUD'] as $currency) : ?>
                                    <option
                                        value="<?php echo esc_attr($currency); ?>"
                                        <?php selected($settings['currency_code'], $currency); ?>
                                    >
                                        <?php echo esc_html($currency); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                </table>

                <h2>Notification Settings</h2>
                <table class="form-table">
                    <?php
                    $this->emailField(
                        'admin_notification_email',
                        'Admin Notification Email',
                        $settings
                    );
                    ?>
                    <tr>
                        <th scope="row">Email Notifications</th>
                        <td>
                            <label>
                                <input
                                    type="checkbox"
                                    name="<?php echo esc_attr(SettingsService::OPTION_NAME); ?>[notifications_enabled]"
                                    value="1"
                                    <?php checked($settings['notifications_enabled'], 1); ?>
                                >
                                Enable email notifications
                            </label>
                        </td>
                    </tr>
                </table>

                <h2>Regional Settings</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="timezone">Timezone</label>
                        </th>
                        <td>
                            <select
                                id="timezone"
                                name="<?php echo esc_attr(SettingsService::OPTION_NAME); ?>[timezone]"
                            >
                                <?php foreach (timezone_identifiers_list() as $timezone) : ?>
                                    <option
                                        value="<?php echo esc_attr($timezone); ?>"
                                        <?php selected($settings['timezone'], $timezone); ?>
                                    >
                                        <?php echo esc_html($timezone); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="date_format">Date Format</label>
                        </th>
                        <td>
                            <select
                                id="date_format"
                                name="<?php echo esc_attr(SettingsService::OPTION_NAME); ?>[date_format]"
                            >
                                <option value="Y-m-d" <?php selected($settings['date_format'], 'Y-m-d'); ?>>2026-12-12</option>
                                <option value="d/m/Y" <?php selected($settings['date_format'], 'd/m/Y'); ?>>12/12/2026</option>
                                <option value="m/d/Y" <?php selected($settings['date_format'], 'm/d/Y'); ?>>12/12/2026 (US)</option>
                                <option value="d-m-Y" <?php selected($settings['date_format'], 'd-m-Y'); ?>>12-12-2026</option>
                            </select>
                        </td>
                    </tr>
                </table>

                <?php submit_button('Save Settings'); ?>
            </form>
        </div>
        <?php
    }

    private function textField(
        string $key,
        string $label,
        array $settings
    ): void {
        ?>
        <tr>
            <th scope="row">
                <label for="<?php echo esc_attr($key); ?>">
                    <?php echo esc_html($label); ?>
                </label>
            </th>
            <td>
                <input
                    type="text"
                    class="regular-text"
                    id="<?php echo esc_attr($key); ?>"
                    name="<?php echo esc_attr(SettingsService::OPTION_NAME); ?>[<?php echo esc_attr($key); ?>]"
                    value="<?php echo esc_attr($settings[$key]); ?>"
                >
            </td>
        </tr>
        <?php
    }

    private function emailField(
        string $key,
        string $label,
        array $settings
    ): void {
        ?>
        <tr>
            <th scope="row">
                <label for="<?php echo esc_attr($key); ?>">
                    <?php echo esc_html($label); ?>
                </label>
            </th>
            <td>
                <input
                    type="email"
                    class="regular-text"
                    id="<?php echo esc_attr($key); ?>"
                    name="<?php echo esc_attr(SettingsService::OPTION_NAME); ?>[<?php echo esc_attr($key); ?>]"
                    value="<?php echo esc_attr($settings[$key]); ?>"
                >
            </td>
        </tr>
        <?php
    }
}
