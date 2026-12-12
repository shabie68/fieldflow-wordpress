<?php

namespace FieldFlow\Core;

use FieldFlow\Frontend\ServiceListing;
use FieldFlow\Frontend\BookingForm;
use FieldFlow\Frontend\BookingConfirmation;
use FieldFlow\Frontend\CustomerBookingHistory;
use FieldFlow\Frontend\Homepage;
use FieldFlow\Frontend\ServicesPage;
use FieldFlow\Frontend\SiteLayout;
use FieldFlow\Frontend\AboutPage;
use FieldFlow\Frontend\FaqPage;
use FieldFlow\Frontend\ContactPage;

defined('ABSPATH') || exit;

final class Plugin
{
    private static ?Plugin $instance = null;

    private function __construct()
    {
    }

    public static function instance(): Plugin
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function init(): void
    {
        add_action('plugins_loaded', [$this, 'maybe_upgrade']);
        add_action('init', [$this, 'register']);
    }

    public function maybe_upgrade(): void
    {
        \FieldFlow\Database\Schema::maybe_upgrade();
    }

    public function register(): void
    {
        $admin_menu = new \FieldFlow\Admin\AdminMenu();

        add_action('admin_menu', [$admin_menu, 'register']);

        $settings_page = new \FieldFlow\Admin\SettingsPage();

        add_action('admin_menu', [$settings_page, 'register']);
        add_action('admin_init', [$settings_page, 'registerSettings']);

        add_action(
            'admin_post_fieldflow_create_customer',
            [$admin_menu, 'handleCreateCustomer']
        );

        add_action(
            'admin_enqueue_scripts',
            [$admin_menu, 'enqueueAssets']
        );

        add_action(
            'admin_post_fieldflow_create_customer_address',
            [$admin_menu, 'handleCreateCustomerAddress']
        );

        add_action(
            'admin_post_fieldflow_update_customer_address',
            [$admin_menu, 'handleUpdateCustomerAddress']
        );

        add_action(
            'admin_post_fieldflow_update_customer',
            [$admin_menu, 'handleUpdateCustomer']
        );

        add_action(
            'admin_post_fieldflow_update_customer_status',
            [$admin_menu, 'handleUpdateCustomerStatus']
        );

        add_action(
            'admin_post_fieldflow_set_default_customer_address',
            [$admin_menu, 'handleSetDefaultCustomerAddress']
        );

        add_action(
            'admin_post_fieldflow_delete_customer_address',
            [$admin_menu, 'handleDeleteCustomerAddress']
        );

        add_action(
            'admin_post_fieldflow_create_service',
            [$admin_menu, 'handleCreateService']
        );

        add_action(
            'admin_post_fieldflow_create_technician',
            [$admin_menu, 'handleCreateTechnician']
        );

        add_action(
            'admin_post_fieldflow_update_technician',
            [$admin_menu, 'handleUpdateTechnician']
        );

        add_action(
            'admin_post_fieldflow_update_technician_status',
            [$admin_menu, 'handleUpdateTechnicianStatus']
        );

        add_action(
            'admin_post_fieldflow_update_service',
            [$admin_menu, 'handleUpdateService']
        );

        add_action(
            'admin_post_fieldflow_update_service_status',
            [$admin_menu, 'handleUpdateServiceStatus']
        );

        add_action(
            'admin_post_fieldflow_update_booking_status',
            [$admin_menu, 'handleUpdateBookingStatus']
        );

        add_action(
            'admin_post_fieldflow_assign_booking_technician',
            [$admin_menu, 'handleAssignBookingTechnician']
        );

        add_action('admin_post_fieldflow_create_booking', [$admin_menu, 'handleCreateBooking']);

        add_action(
            'admin_post_fieldflow_export_booking_report',
            [$admin_menu, 'handleExportBookingReport']
        );

        $service_listing = new ServiceListing();
        $service_listing->register();

        $booking_form = new BookingForm();
        $booking_form->register();

        $booking_confirmation = new BookingConfirmation();
        $booking_confirmation->register();

        $customer_booking_history = new CustomerBookingHistory();
        $customer_booking_history->register();

        $homepage = new Homepage();
        $homepage->register();

        $site_layout = new SiteLayout();
        $site_layout->register();

        $services_page = new ServicesPage();
        $services_page->register();

        $about_page = new AboutPage();
        $about_page->register();

        $faq_page = new FaqPage();
        $faq_page->register();

        $contact_page = new ContactPage();
        $contact_page->register();
    }
}
