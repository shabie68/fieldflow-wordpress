<?php

namespace FieldFlow\Database;

defined('ABSPATH') || exit;

final class Schema
{
    private const DB_VERSION = '1.0.9';

    /**
     * Install or update the FieldFlow database schema.
     */
    public static function install(): void
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $customers_table = $wpdb->prefix . 'customers';
        $addresses_table = $wpdb->prefix . 'customer_addresses';
        $services_table = $wpdb->prefix . 'services';
        $bookings_table = $wpdb->prefix . 'bookings';
        $technicians_table = $wpdb->prefix . 'technicians';
        $assignments_table = $wpdb->prefix . 'booking_assignments';
        $notifications_table = $wpdb->prefix . 'notification_logs';

        // Customers table.
        $customers_sql = "CREATE TABLE {$customers_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned DEFAULT NULL,
            customer_type varchar(20) NOT NULL DEFAULT 'individual',
            first_name varchar(100) NOT NULL,
            last_name varchar(100) NOT NULL DEFAULT '',
            company_name varchar(190) DEFAULT NULL,
            email varchar(190) DEFAULT NULL,
            phone varchar(30) DEFAULT NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY user_id (user_id),
            KEY email (email),
            KEY status (status)
        ) {$charset_collate};";

        // Customer addresses table.
        $addresses_sql = "CREATE TABLE {$addresses_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            customer_id bigint(20) unsigned NOT NULL,
            label varchar(50) NOT NULL DEFAULT 'Home',
            address_line_1 varchar(190) NOT NULL,
            address_line_2 varchar(190) DEFAULT NULL,
            city varchar(100) NOT NULL,
            state varchar(100) DEFAULT NULL,
            postal_code varchar(20) DEFAULT NULL,
            country_code char(2) NOT NULL,
            is_default tinyint(1) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY customer_id (customer_id),
            KEY customer_default (customer_id, is_default)
        ) {$charset_collate};";

        // Services table.
        $services_sql = "CREATE TABLE {$services_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(190) NOT NULL,
            slug varchar(200) NOT NULL,
            description text DEFAULT NULL,
            category varchar(100) NOT NULL,
            base_price decimal(10,2) NOT NULL DEFAULT 0.00,
            estimated_duration smallint(5) unsigned NOT NULL DEFAULT 60,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY slug (slug),
            KEY category (category),
            KEY status (status)
        ) {$charset_collate};";

        // Technicians table.
        $technicians_sql = "CREATE TABLE {$technicians_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned DEFAULT NULL,
            first_name varchar(100) NOT NULL,
            last_name varchar(100) NOT NULL DEFAULT '',
            email varchar(190) DEFAULT NULL,
            phone varchar(30) DEFAULT NULL,
            specialization text DEFAULT NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY user_id (user_id),
            KEY email (email),
            KEY status (status)
        ) {$charset_collate};";

        // Bookings table.
        $bookings_sql = "CREATE TABLE {$bookings_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            booking_number varchar(50) NOT NULL,
            customer_id bigint(20) unsigned NOT NULL,
            service_id bigint(20) unsigned NOT NULL,
            customer_address_id bigint(20) unsigned DEFAULT NULL,

            service_name varchar(190) NOT NULL,
            service_price decimal(10,2) NOT NULL DEFAULT 0.00,
            currency_code char(3) NOT NULL DEFAULT 'PKR',
            estimated_duration smallint(5) unsigned NOT NULL DEFAULT 60,

            address_line_1 varchar(190) NOT NULL,
            address_line_2 varchar(190) DEFAULT NULL,
            city varchar(100) NOT NULL,
            state varchar(100) DEFAULT NULL,
            postal_code varchar(20) DEFAULT NULL,
            country_code char(2) NOT NULL,

            requested_date date NOT NULL,
            requested_time time DEFAULT NULL,

            status varchar(20) NOT NULL DEFAULT 'pending',
            customer_notes text DEFAULT NULL,
            admin_notes text DEFAULT NULL,

            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            completed_at datetime DEFAULT NULL,

            PRIMARY KEY  (id),
            UNIQUE KEY booking_number (booking_number),
            KEY customer_id (customer_id),
            KEY service_id (service_id),
            KEY customer_address_id (customer_address_id),
            KEY status (status),
            KEY requested_date (requested_date),
            KEY customer_status (customer_id, status)
        ) {$charset_collate};";

        // Booking assignments table.
        $assignments_sql = "CREATE TABLE {$assignments_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            booking_id bigint(20) unsigned NOT NULL,
            technician_id bigint(20) unsigned NOT NULL,
            assigned_by bigint(20) unsigned DEFAULT NULL,
            assigned_at datetime NOT NULL,
            unassigned_at datetime DEFAULT NULL,
            notes text DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY booking_id (booking_id),
            KEY technician_id (technician_id),
            KEY assigned_by (assigned_by),
            KEY active_assignment (booking_id, unassigned_at)
        ) {$charset_collate};";

        // Notification logs table.
        $notifications_sql = "CREATE TABLE {$notifications_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            booking_id bigint(20) unsigned DEFAULT NULL,
            technician_id bigint(20) unsigned DEFAULT NULL,
            recipient_email varchar(190) NOT NULL,
            notification_type varchar(50) NOT NULL,
            subject varchar(255) NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'pending',
            error_message text DEFAULT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY booking_id (booking_id),
            KEY technician_id (technician_id),
            KEY notification_type (notification_type),
            KEY status (status),
            KEY created_at (created_at)
        ) {$charset_collate};";

        dbDelta($customers_sql);
        dbDelta($addresses_sql);
        dbDelta($services_sql);
        dbDelta($technicians_sql);
        dbDelta($bookings_sql);
        dbDelta($assignments_sql);
        dbDelta($notifications_sql);


        // Ensure customer email addresses are optional.
        $result = $wpdb->query(
            "ALTER TABLE {$customers_table}
            MODIFY email varchar(190) DEFAULT NULL"
        );

	if ($result === false) {
	    error_log(
	        'FieldFlow database migration failed: ' . $wpdb->last_error
	    );

	    return;
	}

        update_option('fieldflow_db_version', self::DB_VERSION);
    }

    /**
     * Run migrations when the stored schema version is outdated.
     */
    public static function maybe_upgrade(): void
    {
        $installed_version = get_option('fieldflow_db_version');

        if ($installed_version !== self::DB_VERSION) {
            self::install();
        }
    }
}
