<?php

/**
 * Plugin Name: FieldFlow
 * Plugin URI: https://github.com/shabie68/fieldflow-wordpress
 * Description: A Field Service Management System built with WordPress.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.2
 * Author: Shabie Ul Hassan
 * License: MIT
 * License URI: https://github.com/shabie68/fieldflow-wordpress/blob/main/LICENSE
 * Text Domain: fieldflow
 */

defined('ABSPATH') || exit;

define('FIELDFLOW_VERSION', '1.0.0');
define('FIELDFLOW_FILE', __FILE__);
define('FIELDFLOW_PATH', plugin_dir_path(__FILE__));
define('FIELDFLOW_URL', plugin_dir_url(__FILE__));

require_once FIELDFLOW_PATH . 'vendor/autoload.php';

// Register database installation on plugin activation.
register_activation_hook(
    FIELDFLOW_FILE,
    [\FieldFlow\Database\Schema::class, 'install']
);

// Start the application.
\FieldFlow\Core\Plugin::instance()->init();
