<?php

namespace FieldFlow\Admin;

defined('ABSPATH') || exit;

use FieldFlow\Repositories\CustomerRepository;
use FieldFlow\Services\CustomerService;
use FieldFlow\Repositories\CustomerAddressRepository;
use FieldFlow\Services\CustomerAddressService;
use FieldFlow\Repositories\ServiceRepository;
use FieldFlow\Services\ServiceService;
use FieldFlow\Repositories\BookingRepository;
use FieldFlow\Services\BookingService;
use FieldFlow\Repositories\BookingAssignmentRepository;
use FieldFlow\Services\BookingAssignmentService;
use FieldFlow\Repositories\TechnicianRepository;
use FieldFlow\Services\NotificationService;
use FieldFlow\Repositories\NotificationRepository;
use FieldFlow\Services\SettingsService;

final class AdminMenu
{
    public function register(): void
    {
        add_menu_page(
            'FieldFlow',
            'FieldFlow',
            'manage_options',
            'fieldflow',
            [$this, 'renderDashboard'],
            'dashicons-clipboard',
            26
        );

        add_submenu_page(
            'fieldflow',
            'Customers',
            'Customers',
            'manage_options',
            'fieldflow-customers',
            [$this, 'renderCustomers']
        );

        add_submenu_page(
            'fieldflow',
            'Services',
            'Services',
            'manage_options',
            'fieldflow-services',
            [$this, 'renderServices']
        );

        add_submenu_page(
            null,
            'Add Customer',
            'Add Customer',
            'manage_options',
            'fieldflow-add-customer',
            [$this, 'renderAddCustomer']
        );

        add_submenu_page(
            null,
            'Customer Details',
            'Customer Details',
            'manage_options',
            'fieldflow-view-customer',
            [$this, 'renderViewCustomer']
        );

        add_submenu_page(
            null,
            'Edit Customer',
            'Edit Customer',
            'manage_options',
            'fieldflow-edit-customer',
            [$this, 'renderEditCustomer']
        );

        add_submenu_page(
            null,
            'Add Customer Address',
            'Add Customer Address',
            'manage_options',
            'fieldflow-add-customer-address',
            [$this, 'renderAddCustomerAddress']
        );

        add_submenu_page(
            null,
            'Edit Customer Address',
            'Edit Customer Address',
            'manage_options',
            'fieldflow-edit-customer-address',
            [$this, 'renderEditCustomerAddress']
        );

        add_submenu_page(
            null,
            'Add Service',
            'Add Service',
            'manage_options',
            'fieldflow-add-service',
            [$this, 'renderAddService']
        );

        add_submenu_page(
            null,
            'Edit Service',
            'Edit Service',
            'manage_options',
            'fieldflow-edit-service',
            [$this, 'renderEditService']
        );

        add_submenu_page(
            null,
            'Add Technician',
            'Add Technician',
            'manage_options',
            'fieldflow-add-technician',
            [$this, 'renderAddTechnician']
        );

        add_submenu_page(
            null,
            'Edit Technician',
            'Edit Technician',
            'manage_options',
            'fieldflow-edit-technician',
            [$this, 'renderEditTechnician']
        );

        add_submenu_page(
            'fieldflow',
            'Bookings',
            'Bookings',
            'manage_options',
            'fieldflow-bookings',
            [$this, 'renderBookings']
        );

        add_submenu_page(
            null,
            'Booking Details',
            'Booking Details',
            'manage_options',
            'fieldflow-view-booking',
            [$this, 'renderViewBooking']
        );

        add_submenu_page(
            null,
            'Add Booking',
            'Add Booking',
            'manage_options',
            'fieldflow-add-booking',
            [$this, 'renderAddBooking']
        );

        add_submenu_page(
            'fieldflow',
            'Notifications',
            'Notifications',
            'manage_options',
            'fieldflow-notifications',
            [$this, 'renderNotifications']
        );

        add_submenu_page(
            'fieldflow',
            'Technicians',
            'Technicians',
            'manage_options',
            'fieldflow-technicians',
            [$this, 'renderTechnicians']
        );

        add_submenu_page(
            null,
            'Technician Workload',
            'Technician Workload',
            'manage_options',
            'fieldflow-technician-workload',
            [$this, 'renderTechnicianWorkload']
        );

        add_submenu_page(
            'fieldflow',
            'Technician Performance',
            'Performance',
            'manage_options',
            'fieldflow-technician-performance',
            [$this, 'renderTechnicianPerformance']
        );

        add_submenu_page(
            'fieldflow',
            'Booking Reports',
            'Reports',
            'manage_options',
            'fieldflow-booking-reports',
            [$this, 'renderBookingReports']
        );

        add_submenu_page(
            null,
            'Notification Details',
            'Notification Details',
            'manage_options',
            'fieldflow-view-notification',
            [$this, 'renderViewNotification']
        );

        add_action(
            'admin_post_fieldflow_retry_notification',
            [$this, 'handleRetryNotification']
        );
    }

    public function renderDashboard(): void
    {
        echo '<div class="wrap">';
        echo '<h1>FieldFlow Dashboard</h1>';
        echo '<p>Welcome to FieldFlow. Your Field Service Management System.</p>';
        echo '</div>';
    }


    public function renderCustomers(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'fieldflow'));
        }

        $repository = new CustomerRepository();

        $search = isset($_GET['customer_search'])
            ? sanitize_text_field(wp_unslash($_GET['customer_search']))
            : '';

        $per_page = 10;

        $current_page = isset($_GET['paged'])
            ? max(1, absint($_GET['paged']))
            : 1;

        $total_customers = $repository->count($search);

        $total_pages = (int) ceil($total_customers / $per_page);

        if ($total_pages > 0 && $current_page > $total_pages) {
            $current_page = $total_pages;
        }

        $customers = $repository->paginate(
            $current_page,
            $per_page,
            $search
        );

        echo '<div class="wrap">';

        echo '<h1 class="wp-heading-inline">Customers</h1>';

        echo '<a href="' . esc_url(
            admin_url('admin.php?page=fieldflow-add-customer')
        ) . '" class="page-title-action">Add Customer</a>';


        echo '<form method="get" style="margin-top: 20px;">';

        echo '<input type="hidden" name="page" value="fieldflow-customers">';

        echo '<input
            type="search"
            name="customer_search"
            value="' . esc_attr($search) . '"
            placeholder="Search customers..."
        >';

        submit_button('Search', 'secondary', '', false);

        if ($search !== '') {
            echo ' <a href="' . esc_url(
                admin_url('admin.php?page=fieldflow-customers')
            ) . '" class="button">Clear</a>';
        }

        echo '</form>';

        echo '<p>';
        echo esc_html(
            sprintf(
                'Showing %d of %d customers.',
                count($customers),
                $total_customers
            )
        );
        echo '</p>';

        echo '<table class="widefat striped">';

        echo '<thead><tr>';
        echo '<th>ID</th>';
        echo '<th>Customer</th>';
        echo '<th>Type</th>';
        echo '<th>Email</th>';
        echo '<th>Phone</th>';
        echo '<th>Status</th>';
        echo '<th>Created</th>';
        echo '<th>Actions</th>';
        echo '</tr></thead>';

        echo '<tbody>';

        if (empty($customers)) {
            echo '<tr><td colspan="8">No customers found.</td></tr>';
        } else {
            foreach ($customers as $customer) {
                $name = $customer->customer_type === 'business'
                    ? $customer->company_name
                    : trim($customer->first_name . ' ' . $customer->last_name);

                echo '<tr>';
                echo '<td>' . esc_html($customer->id) . '</td>';
                echo '<td>' . esc_html($name) . '</td>';
                echo '<td>' . esc_html(ucfirst($customer->customer_type)) . '</td>';
                echo '<td>' . esc_html($customer->email ?? '—') . '</td>';
                echo '<td>' . esc_html($customer->phone ?? '—') . '</td>';
                echo '<td>' . esc_html(ucfirst($customer->status)) . '</td>';
                echo '<td>' . esc_html($customer->created_at) . '</td>';

                $view_url = add_query_arg(
                    [
                        'page' => 'fieldflow-view-customer',
                        'customer_id' => $customer->id,
                    ],
                    admin_url('admin.php')
                );

                echo '<td>';
                echo '<a href="' . esc_url($view_url) . '">View</a>';
                echo '</td>';

                echo '</tr>';
            }
        }

        echo '</tbody>';
        echo '</table>';

        if ($total_pages > 1) {
            $pagination_base = add_query_arg(
                [
                    'page' => 'fieldflow-customers',
                    'customer_search' => $search,
                    'paged' => '%#%',
                ],
                admin_url('admin.php')
            );

            echo '<div class="tablenav"><div class="tablenav-pages">';

            echo wp_kses_post(
                paginate_links([
                    'base' => $pagination_base,
                    'format' => '',
                    'current' => $current_page,
                    'total' => $total_pages,
                    'prev_text' => '&laquo; Previous',
                    'next_text' => 'Next &raquo;',
                ])
            );

            echo '</div></div>';
        }

        echo '</div>';
    }

    public function renderAddService(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to access this page.',
                    'fieldflow'
                )
            );
        }

        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Add New Service', 'fieldflow'); ?></h1>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="fieldflow_create_service">

                <?php wp_nonce_field('fieldflow_create_service'); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="name">
                                <?php esc_html_e('Service Name', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="text"
                                name="name"
                                id="name"
                                class="regular-text"
                                maxlength="190"
                                required
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="description">
                                <?php esc_html_e('Description', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <textarea
                                name="description"
                                id="description"
                                class="large-text"
                                rows="5"
                            ></textarea>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="category">
                                <?php esc_html_e('Category', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="text"
                                name="category"
                                id="category"
                                class="regular-text"
                                maxlength="100"
                                required
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="base_price">
                                <?php esc_html_e('Base Price', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="number"
                                name="base_price"
                                id="base_price"
                                min="0"
                                step="0.01"
                                required
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="estimated_duration">
                                <?php esc_html_e('Estimated Duration (minutes)', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="number"
                                name="estimated_duration"
                                id="estimated_duration"
                                min="1"
                                max="65535"
                                value="60"
                                required
                            >
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Create Service', 'fieldflow')); ?>
            </form>
        </div>
        <?php
    }

    public function renderEditService(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to access this page.',
                    'fieldflow'
                )
            );
        }

        $service_id = isset($_GET['service_id'])
            ? absint($_GET['service_id'])
            : 0;

        if (!$service_id) {
            wp_die(
                esc_html__('Invalid service ID.', 'fieldflow'),
                '',
                ['response' => 400]
            );
        }

        $repository = new ServiceRepository();
        $service = $repository->find($service_id);

        if (!$service) {
            wp_die(
                esc_html__('Service not found.', 'fieldflow'),
                '',
                ['response' => 404]
            );
        }

        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Edit Service', 'fieldflow'); ?></h1>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="fieldflow_update_service">
                <input type="hidden" name="service_id" value="<?php echo esc_attr($service->id); ?>">

                <?php wp_nonce_field('fieldflow_update_service_' . $service->id); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="name">
                                <?php esc_html_e('Service Name', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="text"
                                name="name"
                                id="name"
                                class="regular-text"
                                maxlength="190"
                                value="<?php echo esc_attr($service->name); ?>"
                                required
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="description">
                                <?php esc_html_e('Description', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <textarea
                                name="description"
                                id="description"
                                class="large-text"
                                rows="5"
                            ><?php echo esc_textarea($service->description ?? ''); ?></textarea>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="category">
                                <?php esc_html_e('Category', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="text"
                                name="category"
                                id="category"
                                class="regular-text"
                                maxlength="100"
                                value="<?php echo esc_attr($service->category); ?>"
                                required
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="base_price">
                                <?php esc_html_e('Base Price', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="number"
                                name="base_price"
                                id="base_price"
                                min="0"
                                step="0.01"
                                value="<?php echo esc_attr($service->base_price); ?>"
                                required
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="estimated_duration">
                                <?php esc_html_e('Estimated Duration (minutes)', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="number"
                                name="estimated_duration"
                                id="estimated_duration"
                                min="1"
                                max="65535"
                                value="<?php echo esc_attr($service->estimated_duration); ?>"
                                required
                            >
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Update Service', 'fieldflow')); ?>
            </form>
        </div>
        <?php
    }

    public function renderBookings(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('You are not allowed to access this page.');
        }

        $repository = new BookingRepository();

        $page = max(1, absint($_GET['paged'] ?? 1));

        $search = sanitize_text_field(
            wp_unslash($_GET['s'] ?? '')
        );

        $status = sanitize_key(
            wp_unslash($_GET['status'] ?? '')
        );

        $per_page = 10;

        $bookings = $repository->paginate(
            $page,
            $per_page,
            $search,
            $status
        );

        $total = $repository->count($search, $status);

        $total_pages = (int) ceil($total / $per_page);

        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">Bookings</h1>
            <?php if (isset($_GET['booking_created']) && $_GET['booking_created'] === '1') : ?>
                <div class="notice notice-success is-dismissible">
                    <p>
                        <?php esc_html_e(
                            'Booking created successfully.',
                            'fieldflow'
                        ); ?>
                    </p>
                </div>
            <?php endif; ?>

            <a
                href="<?php echo esc_url(admin_url('admin.php?page=fieldflow-add-booking')); ?>"
                class="page-title-action"
            >
                Add New Booking
            </a>

            <hr class="wp-header-end">

            <form method="get">
                <input type="hidden" name="page" value="fieldflow-bookings">

                <p class="search-box">
                    <label class="screen-reader-text" for="booking-search">
                        Search Bookings
                    </label>

                    <input
                        type="search"
                        id="booking-search"
                        name="s"
                        value="<?php echo esc_attr($search); ?>"
                        placeholder="Booking number, service or city"
                    >

                    <input
                        type="submit"
                        class="button"
                        value="Search Bookings"
                    >
                </p>

                <div class="tablenav top">
                    <div class="alignleft actions">
                        <select name="status">
                            <option value="">All statuses</option>

                            <?php
                            $statuses = [
                                'pending'    => 'Pending',
                                'confirmed'  => 'Confirmed',
                                'assigned'   => 'Assigned',
                                'in_progress' => 'In Progress',
                                'completed'  => 'Completed',
                                'cancelled'  => 'Cancelled',
                            ];

                            foreach ($statuses as $value => $label) :
                            ?>
                                <option
                                    value="<?php echo esc_attr($value); ?>"
                                    <?php selected($status, $value); ?>
                                >
                                    <?php echo esc_html($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit" class="button">
                            Filter
                        </button>
                    </div>
                </div>
            </form>

            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>Booking Number</th>
                        <th>Service</th>
                        <th>Customer ID</th>
                        <th>Requested Date</th>
                        <th>City</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($bookings)) : ?>
                        <tr>
                            <td colspan="8">No bookings found.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($bookings as $booking) : ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?php echo esc_html($booking->booking_number); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?php echo esc_html($booking->service_name); ?>
                                </td>

                                <td>
                                    <?php echo esc_html($booking->customer_id); ?>
                                </td>

                                <td>
                                    <?php echo esc_html($booking->requested_date); ?>
                                </td>

                                <td>
                                    <?php echo esc_html($booking->city); ?>
                                </td>

                                <td>
                                    <?php
                                    echo esc_html(
                                        $booking->currency_code . ' ' . $booking->service_price
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php echo esc_html(ucwords(str_replace('_', ' ', $booking->status))); ?>
                                </td>

                                <td>
                                    <a
                                        href="<?php echo esc_url(
                                            admin_url(
                                                'admin.php?page=fieldflow-view-booking&booking_id=' .
                                                absint($booking->id)
                                            )
                                        ); ?>"
                                    >
                                        View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ($total_pages > 1) : ?>
                <div class="tablenav">
                    <div class="tablenav-pages">
                        <?php
                        echo wp_kses_post(
                            paginate_links([
                                'base' => add_query_arg(
                                    [
                                        'page'   => 'fieldflow-bookings',
                                        'paged'  => '%#%',
                                        's'      => $search,
                                        'status' => $status,
                                    ],
                                    admin_url('admin.php')
                                ),
                                'format'    => '',
                                'current'   => $page,
                                'total'     => $total_pages,
                                'prev_text' => '&laquo;',
                                'next_text' => '&raquo;',
                            ])
                        );
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    public function renderViewBooking(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to access this page.', 'fieldflow')
            );
        }

        $booking_id = isset($_GET['booking_id'])
            ? absint($_GET['booking_id'])
            : 0;

        if ($booking_id <= 0) {
            wp_die(esc_html__('Invalid booking ID.', 'fieldflow'));
        }

        $booking_repository = new BookingRepository();
        $booking = $booking_repository->find($booking_id);

        if (!$booking) {
            wp_die(esc_html__('Booking not found.', 'fieldflow'));
        }

        echo '<div class="wrap">';

        echo '<h1>' . esc_html($booking->booking_number) . '</h1>';

        if (isset($_GET['assignment_updated']) && $_GET['assignment_updated'] === '1') {
            echo '<div class="notice notice-success is-dismissible">';
            echo '<p>' . esc_html__('Technician assigned successfully.', 'fieldflow') . '</p>';
            echo '</div>';
        }

        echo '<p><a href="' . esc_url(
            admin_url('admin.php?page=fieldflow-bookings')
        ) . '" class="button">&larr; Back to Bookings</a></p>';

        echo '<h2>Booking Information</h2>';

        echo '<table class="form-table">';

        $fields = [
            'Booking Number' => $booking->booking_number,
            'Status' => ucfirst(str_replace('_', ' ', $booking->status)),
            'Service' => $booking->service_name,
            'Service Price' => $booking->currency_code . ' ' . $booking->service_price,
            'Estimated Duration' => $booking->estimated_duration . ' minutes',
            'Requested Date' => $booking->requested_date,
            'Requested Time' => $booking->requested_time ?: 'Not specified',
            'Customer ID' => $booking->customer_id,
            'Service ID' => $booking->service_id,
        ];

        foreach ($fields as $label => $value) {
            echo '<tr>';
            echo '<th scope="row">' . esc_html($label) . '</th>';
            echo '<td>' . esc_html((string) $value) . '</td>';
            echo '</tr>';
        }

        echo '</table>';

        echo '<h2>Service Address</h2>';

        echo '<table class="form-table">';

        $address_fields = [
            'Address Line 1' => $booking->address_line_1,
            'Address Line 2' => $booking->address_line_2 ?: '—',
            'City' => $booking->city,
            'State' => $booking->state ?: '—',
            'Postal Code' => $booking->postal_code ?: '—',
            'Country' => $booking->country_code,
        ];

        foreach ($address_fields as $label => $value) {
            echo '<tr>';
            echo '<th scope="row">' . esc_html($label) . '</th>';
            echo '<td>' . esc_html((string) $value) . '</td>';
            echo '</tr>';
        }

        echo '</table>';

        echo '<h2>Notes</h2>';

        echo '<table class="form-table">';

        echo '<tr>';
        echo '<th scope="row">Customer Notes</th>';
        echo '<td>' . nl2br(esc_html($booking->customer_notes ?: '—')) . '</td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row">Admin Notes</th>';
        echo '<td>' . nl2br(esc_html($booking->admin_notes ?: '—')) . '</td>';
        echo '</tr>';

        echo '</table>';

        // Technician assignment.
        $assignment_repository = new BookingAssignmentRepository();
        $technician_repository = new TechnicianRepository();

        $active_assignment = $assignment_repository->findActiveByBookingId(
            $booking_id
        );

        $assigned_technician = $active_assignment
            ? $technician_repository->find(
                (int) $active_assignment->technician_id
            )
            : null;

        $technicians = array_filter(
            $technician_repository->all(),
            static fn($technician) => $technician->status === 'active'
        );

        echo '<h2>Technician Assignment</h2>';

        if ($assigned_technician) {
            echo '<p><strong>Currently Assigned:</strong> ' .
                esc_html(
                    trim(
                        $assigned_technician->first_name . ' ' .
                        $assigned_technician->last_name
                    )
                ) .
                '</p>';
        } else {
            echo '<p>No technician assigned yet.</p>';
        }

        if (in_array($booking->status, ['confirmed', 'assigned', 'in_progress'], true)) {
            echo '<form method="POST" action="' .
                esc_url(admin_url('admin-post.php')) .
                '">';

            echo '<input type="hidden" name="action" value="fieldflow_assign_booking_technician">';

            echo '<input type="hidden" name="booking_id" value="' .
                esc_attr($booking_id) . '">';

            wp_nonce_field(
                'fieldflow_assign_booking_technician_' . $booking_id
            );

            echo '<table class="form-table">';

            echo '<tr>';
            echo '<th scope="row"><label for="technician_id">Technician</label></th>';
            echo '<td>';
            echo '<select name="technician_id" id="technician_id" required>';
            echo '<option value="">Select a technician</option>';

            foreach ($technicians as $technician) {
                echo '<option value="' . esc_attr($technician->id) . '">';

                echo esc_html(
                    trim(
                        $technician->first_name . ' ' .
                        $technician->last_name
                    )
                );

                echo '</option>';
            }

            echo '</select>';
            echo '</td>';
            echo '</tr>';

            echo '<tr>';
            echo '<th scope="row"><label for="assignment_notes">Assignment Notes</label></th>';
            echo '<td><textarea name="notes" id="assignment_notes" rows="3" class="large-text"></textarea></td>';
            echo '</tr>';

            echo '</table>';

            submit_button(
                $active_assignment ? 'Reassign Technician' : 'Assign Technician'
            );

            echo '</form>';
        } else {
            echo '<p>Technician assignment is available after the booking is confirmed.</p>';
        }

        // Assignment history.
        $assignment_history = $assignment_repository->findHistoryByBookingId(
            $booking_id
        );

        echo '<h3>Assignment History</h3>';

        if (empty($assignment_history)) {
            echo '<p>No assignment history available.</p>';
        } else {
            echo '<table class="widefat striped">';
            echo '<thead><tr>';
            echo '<th>Technician</th>';
            echo '<th>Assigned At</th>';
            echo '<th>Unassigned At</th>';
            echo '<th>Notes</th>';
            echo '</tr></thead>';
            echo '<tbody>';

            foreach ($assignment_history as $history) {
                $history_technician = $technician_repository->find(
                    (int) $history->technician_id
                );

                $technician_name = $history_technician
                    ? trim(
                        $history_technician->first_name . ' ' .
                        $history_technician->last_name
                    )
                    : 'Unknown Technician';

                echo '<tr>';

                echo '<td>' . esc_html($technician_name) . '</td>';
                echo '<td>' . esc_html($history->assigned_at) . '</td>';
                echo '<td>' . esc_html($history->unassigned_at ?: 'Currently Assigned') . '</td>';
                echo '<td>' . esc_html($history->notes ?: '—') . '</td>';

                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table>';
        }

        

        // Booking status actions.
        echo '<h2>Booking Actions</h2>';

        $available_statuses = [
            'pending' => [
                'confirmed' => 'Confirm Booking',
                'cancelled' => 'Cancel Booking',
            ],
            'confirmed' => [
                'assigned' => 'Mark as Assigned',
                'cancelled' => 'Cancel Booking',
            ],
            'assigned' => [
                'in_progress' => 'Start Work',
                'cancelled' => 'Cancel Booking',
            ],
            'in_progress' => [
                'completed' => 'Complete Booking',
            ],
        ];

        $actions = $available_statuses[$booking->status] ?? [];

        if (empty($actions)) {
            echo '<p>No further status changes are available.</p>';
        } else {
            foreach ($actions as $next_status => $label) {
                echo '<form method="POST" action="' .
                    esc_url(admin_url('admin-post.php')) .
                    '" style="display:inline-block; margin-right:8px;">';

                echo '<input type="hidden" name="action" value="fieldflow_update_booking_status">';

                echo '<input type="hidden" name="booking_id" value="' .
                    esc_attr($booking_id) . '">';

                echo '<input type="hidden" name="status" value="' .
                    esc_attr($next_status) . '">';

                wp_nonce_field(
                    'fieldflow_update_booking_status_' . $booking_id
                );

                echo '<button type="submit" class="button button-primary" onclick="return confirm(\'' .
                    esc_js('Are you sure you want to ' . strtolower($label) . '?') .
                    '\');">';

                echo esc_html($label);

                echo '</button>';

                echo '</form>';
            }
        }

        echo '</div>';
    }

    public function renderAddBooking(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to access this page.',
                    'fieldflow'
                )
            );
        }

        $customer_repository = new CustomerRepository();
        $service_repository = new ServiceRepository();

        $customers = array_filter(
            $customer_repository->all(),
            fn($customer) => $customer->status === 'active'
        );

        $services = array_filter(
            $service_repository->all(),
            fn($service) => $service->status === 'active'
        );

        $address_repository = new CustomerAddressRepository();

        $addresses_by_customer = [];

        foreach ($customers as $customer) {
            $customer_addresses = $address_repository->findByCustomerId(
                (int) $customer->id
            );

            $addresses_by_customer[$customer->id] = array_map(
                static function ($address) {
                    return [
                        'id' => (int) $address->id,
                        'label' => $address->label,
                        'address_line_1' => $address->address_line_1,
                        'city' => $address->city,
                    ];
                },
                $customer_addresses
            );
        }

        wp_add_inline_script(
            'fieldflow-booking-form',
            'window.fieldFlowBookingAddresses = ' .
                wp_json_encode($addresses_by_customer) . ';',
            'before'
        );

        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Add New Booking', 'fieldflow'); ?></h1>

            <?php if (empty($customers)) : ?>
                <div class="notice notice-warning">
                    <p>
                        <?php esc_html_e(
                            'No active customers are available. Please create an active customer first.',
                            'fieldflow'
                        ); ?>
                    </p>
                </div>
            <?php elseif (empty($services)) : ?>
                <div class="notice notice-warning">
                    <p>
                        <?php esc_html_e(
                            'No active services are available. Please create an active service first.',
                            'fieldflow'
                        ); ?>
                    </p>
                </div>
            <?php else : ?>

                <form
                    method="post"
                    action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                >
                    <input
                        type="hidden"
                        name="action"
                        value="fieldflow_create_booking"
                    >

                    <?php wp_nonce_field('fieldflow_create_booking'); ?>

                    <table class="form-table">

                        <tr>
                            <th scope="row">
                                <label for="customer_id">
                                    <?php esc_html_e('Customer', 'fieldflow'); ?>
                                </label>
                            </th>

                            <td>
                                <select
                                    name="customer_id"
                                    id="customer_id"
                                    class="regular-text"
                                    required
                                >
                                    <option value="">
                                        <?php esc_html_e(
                                            'Select Customer',
                                            'fieldflow'
                                        ); ?>
                                    </option>

                                    <?php foreach ($customers as $customer) : ?>
                                        <option value="<?php echo esc_attr($customer->id); ?>">
                                            <?php
                                            $customer_name = $customer->customer_type === 'business'
                                                ? $customer->company_name
                                                : trim(
                                                    $customer->first_name . ' ' .
                                                    $customer->last_name
                                                );

                                            echo esc_html($customer_name);
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="service_id">
                                    <?php esc_html_e('Service', 'fieldflow'); ?>
                                </label>
                            </th>

                            <td>
                                <select
                                    name="service_id"
                                    id="service_id"
                                    class="regular-text"
                                    required
                                >
                                    <option value="">
                                        <?php esc_html_e(
                                            'Select Service',
                                            'fieldflow'
                                        ); ?>
                                    </option>

                                    <?php foreach ($services as $service) : ?>
                                        <option value="<?php echo esc_attr($service->id); ?>">
                                            <?php
                                            echo esc_html(
                                                $service->name . ' - ' .
                                                SettingsService::get('currency_code') . ' ' .
                                                number_format(
                                                    (float) $service->base_price,
                                                    2
                                                )
                                            );
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="customer_address_id">
                                    <?php esc_html_e('Customer Address', 'fieldflow'); ?>
                                </label>
                            </th>

                            <td>
                                <select
                                    name="customer_address_id"
                                    id="customer_address_id"
                                    class="regular-text"
                                    required
                                    disabled
                                >
                                    <option value="">
                                        <?php esc_html_e(
                                            'Select a customer first',
                                            'fieldflow'
                                        ); ?>
                                    </option>
                                </select>

                                <p class="description">
                                    <?php esc_html_e(
                                        'Select a customer to load their addresses.',
                                        'fieldflow'
                                    ); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="requested_date">
                                    <?php esc_html_e('Requested Date', 'fieldflow'); ?>
                                </label>
                            </th>

                            <td>
                                <input
                                    type="date"
                                    name="requested_date"
                                    id="requested_date"
                                    min="<?php echo esc_attr(current_time('Y-m-d')); ?>"
                                    value="<?php echo esc_attr(current_time('Y-m-d')); ?>"
                                    required
                                >
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="requested_time">
                                    <?php esc_html_e('Requested Time', 'fieldflow'); ?>
                                </label>
                            </th>

                            <td>
                                <input
                                    type="time"
                                    name="requested_time"
                                    id="requested_time"
                                >

                                <p class="description">
                                    <?php esc_html_e(
                                        'Optional.',
                                        'fieldflow'
                                    ); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="customer_notes">
                                    <?php esc_html_e('Customer Notes', 'fieldflow'); ?>
                                </label>
                            </th>

                            <td>
                                <textarea
                                    name="customer_notes"
                                    id="customer_notes"
                                    class="large-text"
                                    rows="5"
                                ></textarea>
                            </td>
                        </tr>

                    </table>

                    <?php submit_button(__('Create Booking', 'fieldflow')); ?>

                </form>

            <?php endif; ?>
        </div>
        <?php
    }

    public function handleCreateBooking(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to perform this action.',
                    'fieldflow'
                )
            );
        }

        check_admin_referer('fieldflow_create_booking');

        $booking_service = new BookingService(
            new BookingRepository(),
            new CustomerRepository(),
            new CustomerAddressRepository(),
            new ServiceRepository()
        );

        $result = $booking_service->create([
            'customer_id' => isset($_POST['customer_id'])
                ? absint($_POST['customer_id'])
                : 0,

            'service_id' => isset($_POST['service_id'])
                ? absint($_POST['service_id'])
                : 0,

            'customer_address_id' => isset($_POST['customer_address_id'])
                ? absint($_POST['customer_address_id'])
                : 0,

            'requested_date' => isset($_POST['requested_date'])
                ? sanitize_text_field(wp_unslash($_POST['requested_date']))
                : '',

            'requested_time' => isset($_POST['requested_time'])
                ? sanitize_text_field(wp_unslash($_POST['requested_time']))
                : '',

            'customer_notes' => isset($_POST['customer_notes'])
                ? sanitize_textarea_field(wp_unslash($_POST['customer_notes']))
                : '',
        ]);

        if (is_wp_error($result)) {
            wp_die(
                esc_html($result->get_error_message()),
                esc_html__('Unable to create booking', 'fieldflow'),
                ['response' => 400]
            );
        }

        // Send booking confirmation to the customer.
        $notification_service = new NotificationService(
            new BookingRepository(),
            new CustomerRepository()
        );

        $notification_service->sendBookingConfirmation($result);
        $notification_service->sendAdminBookingNotification($result);

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'fieldflow-bookings',
                    'booking_created' => 1,
                ],
                admin_url('admin.php')
            )
        );

        exit;
    }


    public function handleUpdateBookingStatus(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to perform this action.');
        }

        $booking_id = isset($_POST['booking_id'])
            ? absint($_POST['booking_id'])
            : 0;

        $status = isset($_POST['status'])
            ? sanitize_key(wp_unslash($_POST['status']))
            : '';

        if ($booking_id <= 0) {
            wp_die('Invalid booking ID.');
        }

        check_admin_referer(
            'fieldflow_update_booking_status_' . $booking_id
        );

        $booking_repository = new BookingRepository();

        $booking_service = new BookingService(
            $booking_repository,
            new CustomerRepository(),
            new CustomerAddressRepository(),
            new ServiceRepository()
        );

        $result = $booking_service->updateStatus(
            $booking_id,
            $status
        );

        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()));
        }

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'fieldflow-view-booking',
                    'booking_id' => $booking_id,
                    'status_updated' => '1',
                ],
                admin_url('admin.php')
            )
        );

        exit;
    }

    /**
     * Handle booking technician assignment.
     */
    public function handleAssignBookingTechnician(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to perform this action.', 'fieldflow')
            );
        }

        $booking_id = isset($_POST['booking_id'])
            ? absint($_POST['booking_id'])
            : 0;

        if ($booking_id <= 0) {
            wp_die(esc_html__('Invalid booking ID.', 'fieldflow'));
        }

        check_admin_referer(
            'fieldflow_assign_booking_technician_' . $booking_id
        );

        $technician_id = isset($_POST['technician_id'])
            ? absint($_POST['technician_id'])
            : 0;

        $notes = isset($_POST['notes'])
            ? sanitize_textarea_field(wp_unslash($_POST['notes']))
            : '';

        $booking_service = new BookingService(
            new BookingRepository(),
            new CustomerRepository(),
            new CustomerAddressRepository(),
            new ServiceRepository()
        );

        $assignment_service = new BookingAssignmentService(
            new BookingAssignmentRepository(),
            new BookingRepository(),
            new TechnicianRepository(),
            $booking_service
        );

        $result = $assignment_service->assign(
            $booking_id,
            $technician_id,
            $notes
        );

        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()));
        }

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'fieldflow-view-booking',
                    'booking_id' => $booking_id,
                    'assignment_updated' => '1',
                ],
                admin_url('admin.php')
            )
        );

        exit;
    }

    public function renderServices(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to access this page.',
                    'fieldflow'
                )
            );
        }

        $repository = new ServiceRepository();

        $search = isset($_GET['service_search'])
            ? sanitize_text_field(wp_unslash($_GET['service_search']))
            : '';

        $status = isset($_GET['service_status'])
            ? sanitize_key(wp_unslash($_GET['service_status']))
            : '';

        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        $page = isset($_GET['paged'])
            ? max(1, absint($_GET['paged']))
            : 1;

        $per_page = 10;

        $services = $repository->paginate(
            $page,
            $per_page,
            $search,
            $status
        );

        $total_services = $repository->count($search, $status);
        $total_pages = (int) ceil($total_services / $per_page);

        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">
                <?php esc_html_e('Services', 'fieldflow'); ?>
            </h1>

            <a href="<?php echo esc_url(admin_url('admin.php?page=fieldflow-add-service')); ?>"
            class="page-title-action">
                <?php esc_html_e('Add New Service', 'fieldflow'); ?>
            </a>

            <hr class="wp-header-end">

            <?php if (isset($_GET['service_created']) && '1' === $_GET['service_created']) : ?>
                <div class="notice notice-success is-dismissible">
                    <p>
                        <?php esc_html_e('Service created successfully.', 'fieldflow'); ?>
                    </p>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['service_updated']) && '1' === $_GET['service_updated']) : ?>
                <div class="notice notice-success is-dismissible">
                    <p>
                        <?php esc_html_e('Service updated successfully.', 'fieldflow'); ?>
                    </p>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['service_status_updated']) && '1' === $_GET['service_status_updated']) : ?>
                <div class="notice notice-success is-dismissible">
                    <p>
                        <?php esc_html_e('Service status updated successfully.', 'fieldflow'); ?>
                    </p>
                </div>
            <?php endif; ?>

            <form method="get">
                <input type="hidden" name="page" value="fieldflow-services">

                <select name="service_status">
                    <option value="">
                        <?php esc_html_e('All Services', 'fieldflow'); ?>
                    </option>

                    <option value="active" <?php selected($status, 'active'); ?>>
                        <?php esc_html_e('Active', 'fieldflow'); ?>
                    </option>

                    <option value="inactive" <?php selected($status, 'inactive'); ?>>
                        <?php esc_html_e('Inactive', 'fieldflow'); ?>
                    </option>
                </select>

                <p class="search-box">
                    <label class="screen-reader-text" for="service-search-input">
                        <?php esc_html_e('Search Services:', 'fieldflow'); ?>
                    </label>

                    <input
                        type="search"
                        id="service-search-input"
                        name="service_search"
                        value="<?php echo esc_attr($search); ?>"
                    >

                    <?php submit_button(
                        __('Search Services', 'fieldflow'),
                        'button',
                        '',
                        false
                    ); ?>
                </p>
            </form>

            <p>
                <?php
                printf(
                    esc_html__('Total services: %d', 'fieldflow'),
                    $total_services
                );
                ?>
            </p>

            <table class="widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Name', 'fieldflow'); ?></th>
                        <th><?php esc_html_e('Category', 'fieldflow'); ?></th>
                        <th><?php esc_html_e('Base Price', 'fieldflow'); ?></th>
                        <th><?php esc_html_e('Duration', 'fieldflow'); ?></th>
                        <th><?php esc_html_e('Status', 'fieldflow'); ?></th>
                        <th><?php esc_html_e('Actions', 'fieldflow'); ?></th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($services)) : ?>
                        <tr>
                            <td colspan="6">
                                <?php esc_html_e('No services found.', 'fieldflow'); ?>
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($services as $service) : ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?php echo esc_html($service->name); ?>
                                    </strong>
                                </td>

                                <td><?php echo esc_html($service->category); ?></td>

                                <td>
                                    <?php
                                    echo esc_html(
                                        number_format((float) $service->base_price, 2)
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    printf(
                                        esc_html__('%d minutes', 'fieldflow'),
                                        (int) $service->estimated_duration
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php echo esc_html(ucfirst($service->status)); ?>
                                </td>

                                <td>
                                    <a href="<?php
                                        echo esc_url(
                                            admin_url(
                                                'admin.php?page=fieldflow-edit-service&service_id=' .
                                                absint($service->id)
                                            )
                                        );
                                    ?>">
                                        <?php esc_html_e('Edit', 'fieldflow'); ?>
                                    </a>

                                    |

                                    <?php if ('active' === $service->status) : ?>
                                        <a
                                            href="<?php
                                                echo esc_url(
                                                    wp_nonce_url(
                                                        admin_url(
                                                            'admin-post.php?action=fieldflow_update_service_status' .
                                                            '&service_id=' . absint($service->id) .
                                                            '&status=inactive'
                                                        ),
                                                        'fieldflow_update_service_status_' . absint($service->id)
                                                    )
                                                );
                                            ?>"
                                            onclick="return confirm('<?php echo esc_js(__('Deactivate this service?', 'fieldflow')); ?>');"
                                        >
                                            <?php esc_html_e('Deactivate', 'fieldflow'); ?>
                                        </a>
                                    <?php else : ?>
                                        <a
                                            href="<?php
                                                echo esc_url(
                                                    wp_nonce_url(
                                                        admin_url(
                                                            'admin-post.php?action=fieldflow_update_service_status' .
                                                            '&service_id=' . absint($service->id) .
                                                            '&status=active'
                                                        ),
                                                        'fieldflow_update_service_status_' . absint($service->id)
                                                    )
                                                );
                                            ?>"
                                            onclick="return confirm('<?php echo esc_js(__('Activate this service?', 'fieldflow')); ?>');"
                                        >
                                            <?php esc_html_e('Activate', 'fieldflow'); ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ($total_pages > 1) : ?>
                <?php
                echo wp_kses_post(
                    paginate_links([
                        'base' => add_query_arg(
                            array_filter([
                                'page' => 'fieldflow-services',
                                'service_search' => $search,
                                'service_status' => $status,
                                'paged' => '%#%',
                            ], static fn($value) => $value !== ''),
                            admin_url('admin.php')
                        ),
                        'format' => '',
                        'current' => $page,
                        'total' => $total_pages,
                    ])
                );
                ?>
            <?php endif; ?>
        </div>
        <?php
    }


    public function renderTechnicians(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to access this page.',
                    'fieldflow'
                )
            );
        }

        $repository = new TechnicianRepository();

        $workload_summary = $repository->getWorkloadSummary();

        $workload_by_technician = [];

        foreach ($workload_summary as $summary) {
            $workload_by_technician[(int) $summary->technician_id] = $summary;
        }

        $search = isset($_GET['technician_search'])
            ? sanitize_text_field(wp_unslash($_GET['technician_search']))
            : '';

        $status = isset($_GET['technician_status'])
            ? sanitize_key(wp_unslash($_GET['technician_status']))
            : '';

        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        $page = isset($_GET['paged'])
            ? max(1, absint($_GET['paged']))
            : 1;

        $per_page = 10;

        $technicians = $repository->paginate(
            $page,
            $per_page,
            $search,
            $status
        );

        $total_technicians = $repository->count($search, $status);
        $total_pages = (int) ceil($total_technicians / $per_page);

        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">
                <?php esc_html_e('Technicians', 'fieldflow'); ?>
            </h1>

            <a
                href="<?php echo esc_url(admin_url('admin.php?page=fieldflow-add-technician')); ?>"
                class="page-title-action"
            >
                <?php esc_html_e('Add New Technician', 'fieldflow'); ?>
            </a>

            <hr class="wp-header-end">

            <?php if (isset($_GET['technician_created']) && '1' === $_GET['technician_created']) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Technician created successfully.', 'fieldflow'); ?></p>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['technician_updated']) && '1' === $_GET['technician_updated']) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Technician updated successfully.', 'fieldflow'); ?></p>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['technician_status_updated']) && '1' === $_GET['technician_status_updated']) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Technician status updated successfully.', 'fieldflow'); ?></p>
                </div>
            <?php endif; ?>

            <form method="get">
                <input type="hidden" name="page" value="fieldflow-technicians">

                <select name="technician_status">
                    <option value="">
                        <?php esc_html_e('All Technicians', 'fieldflow'); ?>
                    </option>

                    <option value="active" <?php selected($status, 'active'); ?>>
                        <?php esc_html_e('Active', 'fieldflow'); ?>
                    </option>

                    <option value="inactive" <?php selected($status, 'inactive'); ?>>
                        <?php esc_html_e('Inactive', 'fieldflow'); ?>
                    </option>
                </select>

                <p class="search-box">
                    <label class="screen-reader-text" for="technician-search-input">
                        <?php esc_html_e('Search Technicians:', 'fieldflow'); ?>
                    </label>

                    <input
                        type="search"
                        id="technician-search-input"
                        name="technician_search"
                        value="<?php echo esc_attr($search); ?>"
                    >

                    <?php submit_button(
                        __('Search Technicians', 'fieldflow'),
                        'button',
                        '',
                        false
                    ); ?>
                </p>
            </form>

            <p>
                <?php
                printf(
                    esc_html__('Total technicians: %d', 'fieldflow'),
                    $total_technicians
                );
                ?>
            </p>

            <table class="widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Name', 'fieldflow'); ?></th>
                        <th><?php esc_html_e('Email', 'fieldflow'); ?></th>
                        <th><?php esc_html_e('Phone', 'fieldflow'); ?></th>
                        <th><?php esc_html_e('Specialization', 'fieldflow'); ?></th>
                        <th><?php esc_html_e('Workload', 'fieldflow'); ?></th>
                        <th><?php esc_html_e('Status', 'fieldflow'); ?></th>
                        <th><?php esc_html_e('Actions', 'fieldflow'); ?></th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($technicians)) : ?>
                        <tr>
                            <td colspan="7">
                                <?php esc_html_e('No technicians found.', 'fieldflow'); ?>
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($technicians as $technician) : ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?php
                                        echo esc_html(
                                            trim($technician->first_name . ' ' . $technician->last_name)
                                        );
                                        ?>
                                    </strong>
                                </td>

                                <td><?php echo esc_html($technician->email ?? '—'); ?></td>

                                <td><?php echo esc_html($technician->phone ?? '—'); ?></td>

                                <td>
                                    <?php echo esc_html($technician->specialization ?? '—'); ?>
                                </td>

                                <td>
                                    <?php
                                    $workload = $workload_by_technician[(int) $technician->id] ?? null;
                                    ?>

                                    <?php if ($workload) : ?>
                                        <strong>
                                            <?php esc_html_e('Active:', 'fieldflow'); ?>
                                            <?php echo esc_html($workload->active_assignments); ?>
                                        </strong>
                                        <br>

                                        <?php esc_html_e('Upcoming:', 'fieldflow'); ?>
                                        <?php echo esc_html($workload->upcoming_bookings); ?>
                                        <br>

                                        <?php esc_html_e('Overdue:', 'fieldflow'); ?>
                                        <strong>
                                            <?php echo esc_html($workload->overdue_bookings); ?>
                                        </strong>

                                        <?php esc_html_e('In Progress:', 'fieldflow'); ?>
                                        <?php echo esc_html($workload->in_progress_jobs); ?>
                                        <br>

                                        <?php esc_html_e('Completed:', 'fieldflow'); ?>
                                        <?php echo esc_html($workload->completed_jobs); ?>
                                    <?php else : ?>
                                        —
                                    <?php endif; ?>


                                    <br><br>
                                    <a href="<?php echo esc_url(
                                        admin_url(
                                            'admin.php?page=fieldflow-technician-workload&technician_id=' .
                                            absint($technician->id)
                                        )
                                    ); ?>">
                                        <?php esc_html_e('View bookings', 'fieldflow'); ?>
                                    </a>
                                </td>

                                <td>
                                    <?php echo esc_html(ucfirst($technician->status)); ?>
                                </td>

                                <td>
                                    <a
                                        href="<?php
                                        echo esc_url(
                                            admin_url(
                                                'admin.php?page=fieldflow-edit-technician&technician_id=' .
                                                absint($technician->id)
                                            )
                                        );
                                        ?>"
                                    >
                                        <?php esc_html_e('Edit', 'fieldflow'); ?>
                                    </a>

                                    |

                                    <?php if ('active' === $technician->status) : ?>
                                        <a
                                            href="<?php
                                            echo esc_url(
                                                wp_nonce_url(
                                                    admin_url(
                                                        'admin-post.php?action=fieldflow_update_technician_status' .
                                                        '&technician_id=' . absint($technician->id) .
                                                        '&status=inactive'
                                                    ),
                                                    'fieldflow_update_technician_status_' . absint($technician->id)
                                                )
                                            );
                                            ?>"
                                            onclick="return confirm('<?php echo esc_js(__('Deactivate this technician?', 'fieldflow')); ?>');"
                                        >
                                            <?php esc_html_e('Deactivate', 'fieldflow'); ?>
                                        </a>
                                    <?php else : ?>
                                        <a
                                            href="<?php
                                            echo esc_url(
                                                wp_nonce_url(
                                                    admin_url(
                                                        'admin-post.php?action=fieldflow_update_technician_status' .
                                                        '&technician_id=' . absint($technician->id) .
                                                        '&status=active'
                                                    ),
                                                    'fieldflow_update_technician_status_' . absint($technician->id)
                                                )
                                            );
                                            ?>"
                                            onclick="return confirm('<?php echo esc_js(__('Activate this technician?', 'fieldflow')); ?>');"
                                        >
                                            <?php esc_html_e('Activate', 'fieldflow'); ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ($total_pages > 1) : ?>
                <?php
                echo wp_kses_post(
                    paginate_links([
                        'base' => add_query_arg(
                            array_filter([
                                'page' => 'fieldflow-technicians',
                                'technician_search' => $search,
                                'technician_status' => $status,
                                'paged' => '%#%',
                            ], static fn($value) => $value !== ''),
                            admin_url('admin.php')
                        ),
                        'format' => '',
                        'current' => $page,
                        'total' => $total_pages,
                    ])
                );
                ?>
            <?php endif; ?>
        </div>
        <?php
    }

    //here add 

    public function renderTechnicianWorkload(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to access this page.',
                    'fieldflow'
                )
            );
        }

        $technician_id = isset($_GET['technician_id'])
            ? absint($_GET['technician_id'])
            : 0;

        if (!$technician_id) {
            wp_die(esc_html__('Invalid technician ID.', 'fieldflow'));
        }

        $technician_repository = new TechnicianRepository();
        $technician = $technician_repository->find($technician_id);

        if (!$technician) {
            wp_die(esc_html__('Technician not found.', 'fieldflow'));
        }

        $assignment_repository = new BookingAssignmentRepository();
        $assignment_type = isset($_GET['assignment_type'])
            ? sanitize_key(wp_unslash($_GET['assignment_type']))
            : 'active';

        if (!in_array($assignment_type, ['active', 'history', 'all'], true)) {
            $assignment_type = 'active';
        }

        $assignment_repository = new BookingAssignmentRepository();
        $bookings = $assignment_repository->findBookingsByTechnicianId(
            $technician_id,
            $assignment_type
        );

        ?>
        <div class="wrap">
            <h1>
                <?php
                echo esc_html(
                    sprintf(
                        __('Workload: %s %s', 'fieldflow'),
                        $technician->first_name,
                        $technician->last_name
                    )
                );
                ?>
            </h1>

            <p>
                <a href="<?php echo esc_url(admin_url('admin.php?page=fieldflow-technicians')); ?>">
                    &larr; <?php esc_html_e('Back to Technicians', 'fieldflow'); ?>
                </a>
            </p>

            <h2><?php esc_html_e('Assigned Bookings', 'fieldflow'); ?></h2>
            <form method="get" style="margin: 15px 0;">
                <input type="hidden" name="page" value="fieldflow-technician-workload">

                <input
                    type="hidden"
                    name="technician_id"
                    value="<?php echo esc_attr($technician_id); ?>"
                >

                <label for="assignment_type">
                    <?php esc_html_e('Assignment Type:', 'fieldflow'); ?>
                </label>

                <select name="assignment_type" id="assignment_type">
                    <option value="active" <?php selected($assignment_type, 'active'); ?>>
                        <?php esc_html_e('Active Assignments', 'fieldflow'); ?>
                    </option>

                    <option value="history" <?php selected($assignment_type, 'history'); ?>>
                        <?php esc_html_e('Previous Assignments', 'fieldflow'); ?>
                    </option>

                    <option value="all" <?php selected($assignment_type, 'all'); ?>>
                        <?php esc_html_e('All Assignments', 'fieldflow'); ?>
                    </option>
                </select>

                <?php submit_button(__('Filter', 'fieldflow'), 'secondary', 'filter', false); ?>
            </form>

            <?php if (empty($bookings)) : ?>
                <p><?php esc_html_e('No active bookings assigned to this technician.', 'fieldflow'); ?></p>
            <?php else : ?>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Booking Number', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Customer', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Service', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Scheduled Date', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Scheduled Time', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Status', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Assigned At', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Unassigned At', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Assignment Notes', 'fieldflow'); ?></th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($bookings as $booking) : ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?php echo esc_html($booking->booking_number); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?php
                                    $customer_name = !empty($booking->company_name)
                                        ? $booking->company_name
                                        : trim(
                                            $booking->first_name . ' ' .
                                            $booking->last_name
                                        );

                                    echo esc_html($customer_name ?: '—');
                                    ?>
                                </td>

                                <td><?php echo esc_html($booking->service_name); ?></td>

                                <td><?php echo esc_html($booking->requested_date ?: '—'); ?></td>

                                <td><?php echo esc_html($booking->requested_time ?: '—'); ?></td>

                                <td><?php echo esc_html(ucfirst($booking->status)); ?></td>

                                <td>
                                    <?php echo esc_html($booking->assigned_at ?: '—'); ?>
                                </td>

                                <td>
                                    <?php echo esc_html($booking->unassigned_at ?: '—'); ?>
                                </td>

                                <td>
                                    <?php echo esc_html($booking->assignment_notes ?: '—'); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
    }

    public function renderTechnicianPerformance(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to access this page.',
                    'fieldflow'
                )
            );
        }

        $date_from = isset($_GET['date_from'])
            ? sanitize_text_field(wp_unslash($_GET['date_from']))
            : '';

        $date_to = isset($_GET['date_to'])
            ? sanitize_text_field(wp_unslash($_GET['date_to']))
            : '';

        // Validate date formats.
        foreach (['date_from', 'date_to'] as $date_field) {
            $value = $$date_field;

            if (
                $value !== '' &&
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
            ) {
                $$date_field = '';
            }
        }

        if (
            $date_from !== '' &&
            $date_to !== '' &&
            $date_from > $date_to
        ) {
            $date_from = '';
            $date_to = '';
        }

        $technician_repository = new TechnicianRepository();

        $technicians = $technician_repository->all();

        $performance = $technician_repository->getPerformanceSummary(
            $date_from,
            $date_to
        );

        $technician_names = [];

        foreach ($technicians as $technician) {
            $technician_names[$technician->id] = trim(
                $technician->first_name . ' ' . $technician->last_name
            );
        }

        $totals = [
            'assigned'   => 0,
            'completed'  => 0,
            'cancelled'  => 0,
            'in_progress' => 0,
        ];

        foreach ($performance as $row) {
            $totals['assigned'] += (int) $row->total_assigned_jobs;
            $totals['completed'] += (int) $row->completed_jobs;
            $totals['cancelled'] += (int) $row->cancelled_jobs;
            $totals['in_progress'] += (int) $row->in_progress_jobs;
        }

        $overall_completion_rate = $totals['assigned'] > 0
            ? round(
                ($totals['completed'] / $totals['assigned']) * 100,
                2
            )
            : 0;

        ?>
        <div class="wrap ff-performance-page">
            <h1><?php esc_html_e('Technician Performance', 'fieldflow'); ?></h1>

            <p>
                <?php esc_html_e(
                    'Review technician assignments, completion rates, and job performance.',
                    'fieldflow'
                ); ?>
            </p>

            <form method="get" class="ff-performance-filters">
                <input
                    type="hidden"
                    name="page"
                    value="fieldflow-technician-performance"
                >

                <label for="date_from">
                    <?php esc_html_e('From:', 'fieldflow'); ?>
                </label>

                <input
                    type="date"
                    id="date_from"
                    name="date_from"
                    value="<?php echo esc_attr($date_from); ?>"
                >

                <label for="date_to">
                    <?php esc_html_e('To:', 'fieldflow'); ?>
                </label>

                <input
                    type="date"
                    id="date_to"
                    name="date_to"
                    value="<?php echo esc_attr($date_to); ?>"
                >

                <?php
                submit_button(
                    __('Apply Filters', 'fieldflow'),
                    'secondary',
                    'filter',
                    false
                );
                ?>

                <a
                    href="<?php echo esc_url(
                        admin_url('admin.php?page=fieldflow-technician-performance')
                    ); ?>"
                    class="button"
                >
                    <?php esc_html_e('Reset', 'fieldflow'); ?>
                </a>
            </form>

            <div class="ff-performance-summary">

                <?php
                $summary_cards = [
                    'Total Assigned Jobs' => $totals['assigned'],
                    'Completed Jobs'      => $totals['completed'],
                    'Cancelled Jobs'      => $totals['cancelled'],
                    'In Progress Jobs'    => $totals['in_progress'],
                    'Completion Rate'     => $overall_completion_rate . '%',
                ];
                ?>

                <?php foreach ($summary_cards as $label => $value) : ?>
                    <div class="card ff-performance-card">
                        <h3><?php echo esc_html($label); ?></h3>
                        <strong>
                            <?php echo esc_html((string) $value); ?>
                        </strong>
                    </div>
                <?php endforeach; ?>

            </div>

            <h2><?php esc_html_e('Technician Performance Details', 'fieldflow'); ?></h2>

            <?php if (empty($performance)) : ?>
                <p><?php esc_html_e('No performance data found.', 'fieldflow'); ?></p>
            <?php else : ?>

                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Technician', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Assigned Jobs', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Completed', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Cancelled', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('In Progress', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Completion Rate', 'fieldflow'); ?></th>
                            <th><?php esc_html_e('Avg. Completion Time', 'fieldflow'); ?></th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($performance as $row) : ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?php
                                        echo esc_html(
                                            $technician_names[$row->technician_id]
                                            ?? 'Technician #' . $row->technician_id
                                        );
                                        ?>
                                    </strong>
                                </td>

                                <td><?php echo esc_html((string) $row->total_assigned_jobs); ?></td>
                                <td><?php echo esc_html((string) $row->completed_jobs); ?></td>
                                <td><?php echo esc_html((string) $row->cancelled_jobs); ?></td>
                                <td><?php echo esc_html((string) $row->in_progress_jobs); ?></td>

                                <td>
                                    <?php
                                    $completion_rate = max(
                                        0,
                                        min(100, (float) $row->completion_rate)
                                    );
                                    ?>
                                    <span class="ff-completion-rate">
                                        <?php echo esc_html(number_format($completion_rate, 2) . '%'); ?>
                                    </span>

                                    <div
                                        class="ff-completion-progress"
                                        role="progressbar"
                                        aria-label="<?php esc_attr_e('Completion rate', 'fieldflow'); ?>"
                                        aria-valuemin="0"
                                        aria-valuemax="100"
                                        aria-valuenow="<?php echo esc_attr((string) $completion_rate); ?>"
                                    >
                                        <span
                                            class="ff-completion-progress-bar"
                                            style="width: <?php echo esc_attr((string) $completion_rate); ?>%;"
                                        ></span>
                                    </div>
                                </td>

                                <td>
                                    <?php
                                    if ($row->average_completion_seconds === null) {
                                        echo '—';
                                    } else {
                                        $total_seconds = (int) round(
                                            (float) $row->average_completion_seconds
                                        );

                                        if ($total_seconds >= 3600) {
                                            $hours = intdiv($total_seconds, 3600);
                                            $minutes = intdiv($total_seconds % 3600, 60);

                                            echo esc_html(
                                                sprintf('%dh %dm', $hours, $minutes)
                                            );
                                        } elseif ($total_seconds >= 60) {
                                            echo esc_html(
                                                number_format($total_seconds / 60, 1) . ' min'
                                            );
                                        } else {
                                            echo esc_html($total_seconds . ' sec');
                                        }
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render booking reports page.
     */
    public function renderBookingReports(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to access this page.');
        }

        $date_from = isset($_GET['date_from'])
            ? sanitize_text_field(wp_unslash($_GET['date_from']))
            : '';

        $date_to = isset($_GET['date_to'])
            ? sanitize_text_field(wp_unslash($_GET['date_to']))
            : '';

        $status = isset($_GET['status'])
            ? sanitize_text_field(wp_unslash($_GET['status']))
            : '';

        $allowed_statuses = [
            'pending',
            'confirmed',
            'assigned',
            'in_progress',
            'completed',
            'cancelled',
        ];

        if (!in_array($status, $allowed_statuses, true)) {
            $status = '';
        }

        $date_from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)
            && checkdate(
                (int) substr($date_from, 5, 2),
                (int) substr($date_from, 8, 2),
                (int) substr($date_from, 0, 4)
            ) ? $date_from : '';

        $date_to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)
            && checkdate(
                (int) substr($date_to, 5, 2),
                (int) substr($date_to, 8, 2),
                (int) substr($date_to, 0, 4)
            ) ? $date_to : '';

        if ($date_from !== '' && $date_to !== '' && $date_from > $date_to) {
            $date_from = '';
            $date_to = '';
        }

        $repository = new BookingRepository();

        $summary = $repository->getReportSummary($date_from, $date_to);

        $currency_totals = $repository->getReportValuesByCurrency(
            $date_from,
            $date_to
        );

        $bookings = $repository->getReportBookings(
            $date_from,
            $date_to,
            $status
        );

        ?>
        <div class="wrap">
            <h1>Booking Reports</h1>

            <form method="get">
                <input type="hidden" name="page" value="fieldflow-booking-reports">

                <label>
                    From:
                    <input
                        type="date"
                        name="date_from"
                        value="<?php echo esc_attr($date_from); ?>"
                    >
                </label>

                <label>
                    To:
                    <input
                        type="date"
                        name="date_to"
                        value="<?php echo esc_attr($date_to); ?>"
                    >
                </label>

                <label>
                    Status:
                    <select name="status">
                        <option value="">All statuses</option>

                        <?php foreach ($allowed_statuses as $allowed_status) : ?>
                            <option
                                value="<?php echo esc_attr($allowed_status); ?>"
                                <?php selected($status, $allowed_status); ?>
                            >
                                <?php echo esc_html(ucwords(str_replace('_', ' ', $allowed_status))); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <?php submit_button('Filter Reports', 'secondary', '', false); ?>
            </form>

            <form
                method="get"
                action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                style="margin-top: 12px;"
            >
                <input
                    type="hidden"
                    name="action"
                    value="fieldflow_export_booking_report"
                >

                <input
                    type="hidden"
                    name="date_from"
                    value="<?php echo esc_attr($date_from); ?>"
                >

                <input
                    type="hidden"
                    name="date_to"
                    value="<?php echo esc_attr($date_to); ?>"
                >

                <input
                    type="hidden"
                    name="status"
                    value="<?php echo esc_attr($status); ?>"
                >

                <?php wp_nonce_field('fieldflow_export_booking_report'); ?>

                <?php submit_button('Export CSV', 'primary', 'submit', false); ?>
            </form>

            <hr>

            <h2>Booking Summary</h2>

            <div class="card" style="max-width: 100%; display: flex; flex-wrap: wrap; gap: 30px;">
                <div>
                    <h3>Total Bookings</h3>
                    <p><?php echo esc_html($summary->total_bookings ?? 0); ?></p>
                </div>

                <div>
                    <h3>Pending</h3>
                    <p><?php echo esc_html($summary->pending_bookings ?? 0); ?></p>
                </div>

                <div>
                    <h3>Confirmed</h3>
                    <p><?php echo esc_html($summary->confirmed_bookings ?? 0); ?></p>
                </div>

                <div>
                    <h3>Assigned</h3>
                    <p><?php echo esc_html($summary->assigned_bookings ?? 0); ?></p>
                </div>

                <div>
                    <h3>In Progress</h3>
                    <p><?php echo esc_html($summary->in_progress_bookings ?? 0); ?></p>
                </div>

                <div>
                    <h3>Completed</h3>
                    <p><?php echo esc_html($summary->completed_bookings ?? 0); ?></p>
                </div>

                <div>
                    <h3>Cancelled</h3>
                    <p><?php echo esc_html($summary->cancelled_bookings ?? 0); ?></p>
                </div>

                <div>
                    <h3>Booking Value</h3>
                    <?php if (empty($currency_totals)) : ?>
                        <p>0.00</p>
                    <?php else : ?>
                        <?php foreach ($currency_totals as $currency_total) : ?>
                            <p>
                                <?php
                                echo esc_html(
                                    $currency_total->currency_code . ' ' .
                                    number_format(
                                        (float) $currency_total->total_value,
                                        2
                                    )
                                );
                                ?>
                            </p>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <h2>Booking Details</h2>

            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>Booking Number</th>
                        <th>Service</th>
                        <th>Requested Date</th>
                        <th>Time</th>
                        <th>City</th>
                        <th>Price</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($bookings)) : ?>
                        <tr>
                            <td colspan="7">No bookings found.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($bookings as $booking) : ?>
                            <tr>
                                <td>
                                    <?php echo esc_html($booking->booking_number); ?>
                                </td>
                                <td>
                                    <?php echo esc_html($booking->service_name); ?>
                                </td>
                                <td>
                                    <?php echo esc_html($booking->requested_date); ?>
                                </td>
                                <td>
                                    <?php echo esc_html($booking->requested_time); ?>
                                </td>
                                <td>
                                    <?php echo esc_html($booking->city); ?>
                                </td>
                                <td>
                                    <?php
                                    echo esc_html(
                                        $booking->currency_code . ' ' .
                                        number_format((float) $booking->service_price, 2)
                                    );
                                    ?>
                                </td>
                                <td>
                                    <?php echo esc_html(ucwords(str_replace('_', ' ', $booking->status))); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Export booking reports as CSV.
     */
    public function handleExportBookingReport(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to export reports.');
        }

        check_admin_referer('fieldflow_export_booking_report');

        $date_from = isset($_GET['date_from'])
            ? sanitize_text_field(wp_unslash($_GET['date_from']))
            : '';

        $date_to = isset($_GET['date_to'])
            ? sanitize_text_field(wp_unslash($_GET['date_to']))
            : '';

        $status = isset($_GET['status'])
            ? sanitize_text_field(wp_unslash($_GET['status']))
            : '';

        $allowed_statuses = [
            'pending',
            'confirmed',
            'assigned',
            'in_progress',
            'completed',
            'cancelled',
        ];

        if (!in_array($status, $allowed_statuses, true)) {
            $status = '';
        }

        foreach (['date_from', 'date_to'] as $date_field) {
            $date = $$date_field;

            if (
                $date !== ''
                && (
                    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
                    || !checkdate(
                        (int) substr($date, 5, 2),
                        (int) substr($date, 8, 2),
                        (int) substr($date, 0, 4)
                    )
                )
            ) {
                $$date_field = '';
            }
        }

        if ($date_from !== '' && $date_to !== '' && $date_from > $date_to) {
            wp_die('Invalid date range.');
        }

        $repository = new BookingRepository();

        $bookings = $repository->getReportBookings(
            $date_from,
            $date_to,
            $status
        );

        nocache_headers();

        header('Content-Type: text/csv; charset=utf-8');
        header(
            'Content-Disposition: attachment; filename="fieldflow-booking-report-' .
            gmdate('Y-m-d') . '.csv"'
        );

        $output = fopen('php://output', 'w');

        if ($output === false) {
            wp_die('Unable to generate CSV export.');
        }

        // UTF-8 BOM for spreadsheet compatibility.
        fwrite($output, "\xEF\xBB\xBF");

        fputcsv($output, [
            'Booking Number',
            'Customer ID',
            'Service',
            'Requested Date',
            'Requested Time',
            'City',
            'Price',
            'Currency',
            'Status',
            'Created At',
        ]);

        foreach ($bookings as $booking) {
            $row = [
                $booking->booking_number,
                $booking->customer_id,
                $booking->service_name,
                $booking->requested_date,
                $booking->requested_time,
                $booking->city,
                $booking->service_price,
                $booking->currency_code,
                $booking->status,
                $booking->created_at,
            ];

            // Prevent spreadsheet formula injection.
            foreach ($row as &$value) {
                $value = (string) $value;

                if (preg_match('/^[\s\x00-\x1F]*[=+\-@]/', $value)) {
                    $value = "'" . $value;
                }
            }

            unset($value);

            fputcsv($output, $row);
        }

        fclose($output);
        exit;
    }
    public function renderAddTechnician(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to access this page.',
                    'fieldflow'
                )
            );
        }

        $users = get_users([
            'orderby' => 'display_name',
            'order' => 'ASC',
            'fields' => ['ID', 'display_name', 'user_email'],
        ]);

        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Add New Technician', 'fieldflow'); ?></h1>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="fieldflow_create_technician">

                <?php wp_nonce_field('fieldflow_create_technician'); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="first_name">
                                <?php esc_html_e('First Name', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="text"
                                name="first_name"
                                id="first_name"
                                class="regular-text"
                                maxlength="100"
                                required
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="last_name">
                                <?php esc_html_e('Last Name', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="text"
                                name="last_name"
                                id="last_name"
                                class="regular-text"
                                maxlength="100"
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="email">
                                <?php esc_html_e('Email', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="email"
                                name="email"
                                id="email"
                                class="regular-text"
                                maxlength="190"
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="phone">
                                <?php esc_html_e('Phone', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="text"
                                name="phone"
                                id="phone"
                                class="regular-text"
                                maxlength="30"
                            >
                            <p class="description">
                                <?php esc_html_e('Provide an email address or phone number.', 'fieldflow'); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="specialization">
                                <?php esc_html_e('Specialization', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <textarea
                                name="specialization"
                                id="specialization"
                                class="large-text"
                                rows="4"
                            ></textarea>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="user_id">
                                <?php esc_html_e('WordPress User Account', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <select name="user_id" id="user_id">
                                <option value="0">
                                    <?php esc_html_e('No linked account', 'fieldflow'); ?>
                                </option>

                                <?php foreach ($users as $user) : ?>
                                    <option value="<?php echo esc_attr($user->ID); ?>">
                                        <?php
                                        echo esc_html(
                                            $user->display_name . ' (' . $user->user_email . ')'
                                        );
                                        ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">
                                <?php esc_html_e('Optionally link this technician to an existing WordPress user.', 'fieldflow'); ?>
                            </p>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Create Technician', 'fieldflow')); ?>
            </form>
        </div>
        <?php
    }


    public function renderEditTechnician(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to access this page.',
                    'fieldflow'
                )
            );
        }

        $technician_id = isset($_GET['technician_id'])
            ? absint($_GET['technician_id'])
            : 0;

        if (!$technician_id) {
            wp_die(
                esc_html__('Invalid technician ID.', 'fieldflow'),
                '',
                ['response' => 400]
            );
        }

        $repository = new TechnicianRepository();
        $technician = $repository->find($technician_id);

        if (!$technician) {
            wp_die(
                esc_html__('Technician not found.', 'fieldflow'),
                '',
                ['response' => 404]
            );
        }

        $users = get_users([
            'orderby' => 'display_name',
            'order' => 'ASC',
            'fields' => ['ID', 'display_name', 'user_email'],
        ]);

        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Edit Technician', 'fieldflow'); ?></h1>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="fieldflow_update_technician">

                <input
                    type="hidden"
                    name="technician_id"
                    value="<?php echo esc_attr($technician->id); ?>"
                >

                <?php wp_nonce_field('fieldflow_update_technician_' . $technician->id); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="first_name">
                                <?php esc_html_e('First Name', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="text"
                                name="first_name"
                                id="first_name"
                                class="regular-text"
                                maxlength="100"
                                value="<?php echo esc_attr($technician->first_name); ?>"
                                required
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="last_name">
                                <?php esc_html_e('Last Name', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="text"
                                name="last_name"
                                id="last_name"
                                class="regular-text"
                                maxlength="100"
                                value="<?php echo esc_attr($technician->last_name); ?>"
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="email">
                                <?php esc_html_e('Email', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="email"
                                name="email"
                                id="email"
                                class="regular-text"
                                maxlength="190"
                                value="<?php echo esc_attr($technician->email ?? ''); ?>"
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="phone">
                                <?php esc_html_e('Phone', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <input
                                type="text"
                                name="phone"
                                id="phone"
                                class="regular-text"
                                maxlength="30"
                                value="<?php echo esc_attr($technician->phone ?? ''); ?>"
                            >
                            <p class="description">
                                <?php esc_html_e('Provide an email address or phone number.', 'fieldflow'); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="specialization">
                                <?php esc_html_e('Specialization', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <textarea
                                name="specialization"
                                id="specialization"
                                class="large-text"
                                rows="4"
                            ><?php echo esc_textarea($technician->specialization ?? ''); ?></textarea>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="user_id">
                                <?php esc_html_e('WordPress User Account', 'fieldflow'); ?>
                            </label>
                        </th>
                        <td>
                            <select name="user_id" id="user_id">
                                <option value="0">
                                    <?php esc_html_e('No linked account', 'fieldflow'); ?>
                                </option>

                                <?php foreach ($users as $user) : ?>
                                    <option
                                        value="<?php echo esc_attr($user->ID); ?>"
                                        <?php selected((int) $technician->user_id, (int) $user->ID); ?>
                                    >
                                        <?php
                                        echo esc_html(
                                            $user->display_name . ' (' . $user->user_email . ')'
                                        );
                                        ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Update Technician', 'fieldflow')); ?>
            </form>
        </div>
        <?php
    }



    public function renderAddCustomer(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'fieldflow'));
        }

        echo '<div class="wrap">';
        echo '<h1>Add Customer</h1>';

        if (isset($_GET['fieldflow_error'])) {
            $error = sanitize_text_field(
                wp_unslash($_GET['fieldflow_error'])
            );

            echo '<div class="notice notice-error"><p>';
            echo esc_html($error);
            echo '</p></div>';
        }

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';

        wp_nonce_field('fieldflow_create_customer');

        echo '<input type="hidden" name="action" value="fieldflow_create_customer">';

        echo '<table class="form-table">';

        echo '<tr>';
        echo '<th><label for="customer_type">Customer Type</label></th>';
        echo '<td>';
        echo '<select name="customer_type" id="customer_type">';
        echo '<option value="individual">Individual</option>';
        echo '<option value="business">Business</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th><label for="first_name">First Name</label></th>';
        echo '<td><input type="text" name="first_name" id="first_name" class="regular-text" required></td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th><label for="last_name">Last Name</label></th>';
        echo '<td><input type="text" name="last_name" id="last_name" class="regular-text"></td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th><label for="company_name">Company Name</label></th>';
        echo '<td><input type="text" name="company_name" id="company_name" class="regular-text">';
        echo '<p class="description">Required for business customers.</p></td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th><label for="email">Email</label></th>';
        echo '<td><input type="email" name="email" id="email" class="regular-text"></td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th><label for="phone">Phone</label></th>';
        echo '<td><input type="tel" name="phone" id="phone" class="regular-text"></td>';
        echo '</tr>';

        echo '</table>';

        echo '<p class="description">Provide at least an email address or phone number.</p>';

        submit_button('Save Customer');

        echo '<a href="' . esc_url(
            admin_url('admin.php?page=fieldflow-customers')
        ) . '" class="button">Cancel</a>';

        echo '</form>';
        echo '</div>';
    }

    public function handleCreateCustomer(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to perform this action.', 'fieldflow'));
        }

        check_admin_referer('fieldflow_create_customer');

        $data = [
            'customer_type' => $this->getPostedValue('customer_type'),
            'first_name' => $this->getPostedValue('first_name'),
            'last_name' => $this->getPostedValue('last_name'),
            'company_name' => $this->getPostedValue('company_name'),
            'email' => $this->getPostedValue('email'),
            'phone' => $this->getPostedValue('phone'),
        ];

        $repository = new CustomerRepository();
        $service = new CustomerService($repository);

        $result = $service->create($data);

        if (is_wp_error($result)) {
            $url = add_query_arg(
                [
                    'page' => 'fieldflow-add-customer',
                    'fieldflow_error' => $result->get_error_message(),
                ],
                admin_url('admin.php')
            );

            wp_safe_redirect($url);
            exit;
        }

        wp_safe_redirect(
            admin_url('admin.php?page=fieldflow-customers&created=1')
        );
        exit;
    }

    private function getPostedValue(string $key): string
    {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
            return '';
        }

        return wp_unslash($_POST[$key]);
    }


    public function enqueueAssets(string $hook_suffix): void
    {
        if (
            !in_array(
                $hook_suffix,
                [
                    'admin_page_fieldflow-add-customer',
                    'admin_page_fieldflow-add-booking',
                    'fieldflow_page_fieldflow-technician-performance',
                ],
                true
            )
        ) {
            return;
        }

        if ($hook_suffix === 'fieldflow_page_fieldflow-technician-performance') {
            wp_enqueue_style(
                'fieldflow-admin',
                FIELDFLOW_URL . 'assets/css/admin.css',
                [],
                FIELDFLOW_VERSION
            );
        }

        if ($hook_suffix === 'admin_page_fieldflow-add-customer') {
            wp_enqueue_script(
                'fieldflow-customer-form',
                FIELDFLOW_URL . 'assets/js/customer-form.js',
                [],
                FIELDFLOW_VERSION,
                true
            );
        }

        if ($hook_suffix === 'admin_page_fieldflow-add-booking') {
            wp_enqueue_script(
                'fieldflow-booking-form',
                FIELDFLOW_URL . 'assets/js/booking-form.js',
                [],
                FIELDFLOW_VERSION,
                true
            );
        }
    }


    public function renderViewCustomer(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to access this page.', 'fieldflow')
            );
        }

        $customer_id = isset($_GET['customer_id'])
            ? absint($_GET['customer_id'])
            : 0;

        if ($customer_id <= 0) {
            wp_die(esc_html__('Invalid customer ID.', 'fieldflow'));
        }

        $customer_repository = new CustomerRepository();
        $customer = $customer_repository->find($customer_id);

        if (!$customer) {
            wp_die(esc_html__('Customer not found.', 'fieldflow'));
        }

        $name = $customer->customer_type === 'business'
            ? $customer->company_name
            : trim($customer->first_name . ' ' . $customer->last_name);

        $address_repository = new CustomerAddressRepository();

        $address_service = new CustomerAddressService(
            $address_repository,
            $customer_repository
        );

        $addresses = $address_service->findByCustomerId($customer_id);

        if (is_wp_error($addresses)) {
            wp_die(esc_html($addresses->get_error_message()));
        }

        echo '<div class="wrap">';

        echo '<h1>' . esc_html($name) . '</h1>';

        // Success notices.
        if (isset($_GET['address_created']) && $_GET['address_created'] === '1') {
            echo '<div class="notice notice-success is-dismissible"><p>';
            echo esc_html__('Customer address created successfully.', 'fieldflow');
            echo '</p></div>';
        }

        if (isset($_GET['address_updated']) && $_GET['address_updated'] === '1') {
            echo '<div class="notice notice-success is-dismissible"><p>';
            echo esc_html__('Customer address updated successfully.', 'fieldflow');
            echo '</p></div>';
        }

        if (
            isset($_GET['address_default']) &&
            sanitize_text_field(wp_unslash($_GET['address_default'])) === '1'
        ) {
            echo '<div class="notice notice-success is-dismissible"><p>';
            echo esc_html__('Default address updated successfully.', 'fieldflow');
            echo
            '</p></div>';
        }

        if (isset($_GET['address_deleted']) && $_GET['address_deleted'] === '1') {
            echo '<div class="notice notice-success is-dismissible"><p>';
            echo esc_html__('Customer address deleted successfully.', 'fieldflow');
            echo '</p></div>';
        }

        if (isset($_GET['customer_updated']) && $_GET['customer_updated'] === '1') {
            echo '<div class="notice notice-success is-dismissible"><p>';
            echo esc_html__('Customer updated successfully.', 'fieldflow');
            echo '</p></div>';
        }

        if (isset($_GET['status_updated']) && $_GET['status_updated'] === '1') {
            echo '<div class="notice notice-success is-dismissible"><p>';
            echo esc_html__('Customer status updated successfully.', 'fieldflow');
            echo '</p></div>';
        }

        echo '<p><a href="' . esc_url(
            admin_url('admin.php?page=fieldflow-customers')
        ) . '" class="button">&larr; Back to Customers</a></p>';

        $edit_customer_url = add_query_arg(
            [
                'page' => 'fieldflow-edit-customer',
                'customer_id' => $customer_id,
            ],
            admin_url('admin.php')
        );

        echo '<p><a href="' . esc_url($edit_customer_url) . '" class="button button-primary">';
        echo esc_html__('Edit Customer', 'fieldflow');
        echo '</a></p>';


        $status_action = $customer->status === 'active'
            ? 'inactive'
            : 'active';

        $status_label = $customer->status === 'active'
            ? __('Deactivate Customer', 'fieldflow')
            : __('Activate Customer', 'fieldflow');

        $confirmation_message = $customer->status === 'active'
            ? __('Are you sure you want to deactivate this customer?', 'fieldflow')
            : __('Are you sure you want to activate this customer?', 'fieldflow');

        echo '<form method="POST" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block; margin-left:8px;">';

        echo '<input type="hidden" name="action" value="fieldflow_update_customer_status">';

        echo '<input type="hidden" name="customer_id" value="' . esc_attr($customer_id) . '">';

        echo '<input type="hidden" name="status" value="' . esc_attr($status_action) . '">';

        wp_nonce_field(
            'fieldflow_update_customer_status_' . $customer_id
        );

        echo '<button type="submit" class="button" onclick="return confirm(\'' . esc_js($confirmation_message) . '\');">';

        echo esc_html($status_label);

        echo '</button>';

        echo '</form>';


        // Customer information.
        echo '<h2>Customer Information</h2>';

        echo '<table class="form-table">';

        $fields = [
            'Customer ID' => $customer->id,
            'Customer Type' => ucfirst($customer->customer_type),
            'First Name' => $customer->first_name ?: '—',
            'Last Name' => $customer->last_name ?: '—',
            'Company Name' => $customer->company_name ?: '—',
            'Email' => $customer->email ?: '—',
            'Phone' => $customer->phone ?: '—',
            'Status' => ucfirst($customer->status),
            'Created At' => $customer->created_at,
            'Updated At' => $customer->updated_at,
        ];

        foreach ($fields as $label => $value) {
            echo '<tr>';
            echo '<th>' . esc_html($label) . '</th>';
            echo '<td>' . esc_html((string) $value) . '</td>';
            echo '</tr>';
        }

        echo '</table>';

        // Customer addresses.
        echo '<h2>Addresses</h2>';

        $add_address_url = add_query_arg(
            [
                'page' => 'fieldflow-add-customer-address',
                'customer_id' => $customer_id,
            ],
            admin_url('admin.php')
        );

        echo '<p><a href="' . esc_url($add_address_url) . '" class="button button-primary">';
        echo esc_html__('Add Address', 'fieldflow');
        echo '</a></p>';

        if (empty($addresses)) {
            echo '<p>' . esc_html__(
                'No addresses have been added for this customer yet.',
                'fieldflow'
            ) . '</p>';
        } else {
            echo '<table class="widefat striped">';

            echo '<thead><tr>';
            echo '<th>Label</th>';
            echo '<th>Address</th>';
            echo '<th>City</th>';
            echo '<th>State</th>';
            echo '<th>Postal Code</th>';
            echo '<th>Country</th>';
            echo '<th>Default</th>';
            echo '<th>Actions</th>';
            echo '</tr></thead>';

            echo '<tbody>';

            foreach ($addresses as $address) {
                echo '<tr>';

                echo '<td>' . esc_html($address->label) . '</td>';

                $full_address = $address->address_line_1;

                if (!empty($address->address_line_2)) {
                    $full_address .= ', ' . $address->address_line_2;
                }

                echo '<td>' . esc_html($full_address) . '</td>';
                echo '<td>' . esc_html($address->city) . '</td>';
                echo '<td>' . esc_html($address->state ?: '—') . '</td>';
                echo '<td>' . esc_html($address->postal_code ?: '—') . '</td>';
                echo '<td>' . esc_html($address->country_code) . '</td>';

                // Default column.
                echo '<td>';

                if ((int) $address->is_default === 1) {
                    echo '<strong>Default</strong>';
                } else {
                    echo '—';
                }

                echo '</td>';

                // Actions column.
                echo '<td>';

                $edit_url = add_query_arg(
                    [
                        'page' => 'fieldflow-edit-customer-address',
                        'customer_id' => $customer_id,
                        'address_id' => $address->id,
                    ],
                    admin_url('admin.php')
                );

                echo '<a href="' . esc_url($edit_url) . '">Edit</a>';
                echo ' | ';

                echo '<form method="POST" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block;">';

                echo '<input type="hidden" name="action" value="fieldflow_delete_customer_address">';

                echo '<input type="hidden" name="customer_id" value="' . esc_attr($customer_id) . '">';

                echo '<input type="hidden" name="address_id" value="' . esc_attr($address->id) . '">';

                wp_nonce_field(
                    'fieldflow_delete_customer_address_' . $address->id
                );

                echo '<button type="submit" class="button button-small" onclick="return confirm(\'Are you sure you want to delete this address?\');">';

                echo esc_html__('Delete', 'fieldflow');

                echo '</button>';

                echo '</form>';

                if ((int) $address->is_default !== 1) {
                    echo ' | ';

                    echo '<form method="POST" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block;">';

                    echo '<input type="hidden" name="action" value="fieldflow_set_default_customer_address">';

                    echo '<input type="hidden" name="customer_id" value="' . esc_attr($customer_id) . '">';

                    echo '<input type="hidden" name="address_id" value="' . esc_attr($address->id) . '">';

                    wp_nonce_field(
                        'fieldflow_set_default_customer_address_' . $address->id
                    );

                    echo '<button type="submit" class="button button-small">';
                    echo esc_html__('Set as Default', 'fieldflow');
                    echo '</button>';

                    echo '</form>';
                }

                echo '</td>';

                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table>';
        }

        echo '</div>';
    }


    public function renderAddCustomerAddress(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to access this page.', 'fieldflow')
            );
        }

        $customer_id = isset($_GET['customer_id'])
            ? absint($_GET['customer_id'])
            : 0;

        $customer_repository = new CustomerRepository();
        $customer = $customer_repository->find($customer_id);

        if (!$customer) {
            wp_die(esc_html__('Customer not found.', 'fieldflow'));
        }

        $customer_name = $customer->customer_type === 'business'
            ? $customer->company_name
            : trim($customer->first_name . ' ' . $customer->last_name);

        echo '<div class="wrap">';

        echo '<h1>Add Address</h1>';

        echo '<p>Customer: <strong>' . esc_html($customer_name) . '</strong></p>';

        if (isset($_GET['fieldflow_error'])) {
            echo '<div class="notice notice-error"><p>';
            echo esc_html(
                sanitize_text_field(wp_unslash($_GET['fieldflow_error']))
            );
            echo '</p></div>';
        }

        echo '<form method="post" action="' .
            esc_url(admin_url('admin-post.php')) . '">';

        wp_nonce_field('fieldflow_create_customer_address');

        echo '<input type="hidden" name="action" value="fieldflow_create_customer_address">';
        echo '<input type="hidden" name="customer_id" value="' . esc_attr($customer_id) . '">';

        echo '<table class="form-table">';

        $fields = [
            'label' => ['Address Label', 'text', 'Home'],
            'address_line_1' => ['Address Line 1', 'text', 'Street address'],
            'address_line_2' => ['Address Line 2', 'text', 'Apartment, suite, etc.'],
            'city' => ['City', 'text', 'City'],
            'state' => ['State / Province', 'text', 'State'],
            'postal_code' => ['Postal Code', 'text', 'Postal code'],
            'country_code' => ['Country Code', 'text', 'PK'],
        ];

        foreach ($fields as $key => [$label, $type, $placeholder]) {
            $required = in_array(
                $key,
                ['label', 'address_line_1', 'city', 'country_code'],
                true
            );

            echo '<tr>';
            echo '<th><label for="' . esc_attr($key) . '">' .
                esc_html($label) . '</label></th>';
            echo '<td><input
                type="' . esc_attr($type) . '"
                name="' . esc_attr($key) . '"
                id="' . esc_attr($key) . '"
                class="regular-text"
                placeholder="' . esc_attr($placeholder) . '"
                ' . ($required ? 'required' : '') . '
            ></td>';
            echo '</tr>';
        }

        echo '<tr>';
        echo '<th>Default Address</th>';
        echo '<td><label>';
        echo '<input type="checkbox" name="is_default" value="1">';
        echo ' Set as default address';
        echo '</label></td>';
        echo '</tr>';

        echo '</table>';

        submit_button('Save Address');

        echo '<a href="' . esc_url(
            admin_url('admin.php?page=fieldflow-view-customer&customer_id=' . $customer_id)
        ) . '" class="button">Cancel</a>';

        echo '</form>';
        echo '</div>';
    }

    public function renderEditCustomerAddress(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to access this page.', 'fieldflow')
            );
        }

        $customer_id = isset($_GET['customer_id'])
            ? absint($_GET['customer_id'])
            : 0;

        $address_id = isset($_GET['address_id'])
            ? absint($_GET['address_id'])
            : 0;

        $customer_repository = new CustomerRepository();
        $address_repository = new CustomerAddressRepository();

        $customer = $customer_repository->find($customer_id);

        if (!$customer) {
            wp_die(esc_html__('Customer not found.', 'fieldflow'));
        }

        $service = new CustomerAddressService(
            $address_repository,
            $customer_repository
        );

        $address = $service->find($address_id);

        if (
            !$address ||
            (int) $address->customer_id !== $customer_id
        ) {
            wp_die(esc_html__('Address not found for this customer.', 'fieldflow'));
        }

        echo '<div class="wrap">';
        echo '<h1>Edit Customer Address</h1>';

        if (isset($_GET['fieldflow_error'])) {
            echo '<div class="notice notice-error"><p>';
            echo esc_html(
                sanitize_text_field(wp_unslash($_GET['fieldflow_error']))
            );
            echo '</p></div>';
        }

        echo '<form method="post" action="' .
            esc_url(admin_url('admin-post.php')) . '">';

        wp_nonce_field('fieldflow_update_customer_address');

        echo '<input type="hidden" name="action" value="fieldflow_update_customer_address">';
        echo '<input type="hidden" name="customer_id" value="' . esc_attr($customer_id) . '">';
        echo '<input type="hidden" name="address_id" value="' . esc_attr($address_id) . '">';

        echo '<table class="form-table">';

        $fields = [
            'label' => ['Address Label', 'text'],
            'address_line_1' => ['Address Line 1', 'text'],
            'address_line_2' => ['Address Line 2', 'text'],
            'city' => ['City', 'text'],
            'state' => ['State / Province', 'text'],
            'postal_code' => ['Postal Code', 'text'],
            'country_code' => ['Country Code', 'text'],
        ];

        foreach ($fields as $key => [$label, $type]) {
            $required = in_array(
                $key,
                ['label', 'address_line_1', 'city', 'country_code'],
                true
            );

            echo '<tr>';
            echo '<th><label for="' . esc_attr($key) . '">' .
                esc_html($label) . '</label></th>';

            echo '<td><input
                type="' . esc_attr($type) . '"
                name="' . esc_attr($key) . '"
                id="' . esc_attr($key) . '"
                class="regular-text"
                value="' . esc_attr($address->$key ?? '') . '"
                ' . ($required ? 'required' : '') . '
            ></td>';

            echo '</tr>';
        }

        echo '</table>';

        submit_button('Update Address');

        echo '<a href="' . esc_url(
            admin_url(
                'admin.php?page=fieldflow-view-customer&customer_id=' . $customer_id
            )
        ) . '" class="button">Cancel</a>';

        echo '</form>';
        echo '</div>';
    }

    public function handleUpdateCustomerAddress(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to perform this action.', 'fieldflow')
            );
        }

        check_admin_referer('fieldflow_update_customer_address');

        $customer_id = isset($_POST['customer_id'])
            ? absint($_POST['customer_id'])
            : 0;

        $address_id = isset($_POST['address_id'])
            ? absint($_POST['address_id'])
            : 0;

        $data = [
            'label' => $this->getPostedValue('label'),
            'address_line_1' => $this->getPostedValue('address_line_1'),
            'address_line_2' => $this->getPostedValue('address_line_2'),
            'city' => $this->getPostedValue('city'),
            'state' => $this->getPostedValue('state'),
            'postal_code' => $this->getPostedValue('postal_code'),
            'country_code' => $this->getPostedValue('country_code'),
        ];

        $customer_repository = new CustomerRepository();
        $address_repository = new CustomerAddressRepository();

        $service = new CustomerAddressService(
            $address_repository,
            $customer_repository
        );

        $result = $service->update(
            $customer_id,
            $address_id,
            $data
        );

        if (is_wp_error($result)) {
            $url = add_query_arg(
                [
                    'page' => 'fieldflow-edit-customer-address',
                    'customer_id' => $customer_id,
                    'address_id' => $address_id,
                    'fieldflow_error' => $result->get_error_message(),
                ],
                admin_url('admin.php')
            );

            wp_safe_redirect($url);
            exit;
        }

        wp_safe_redirect(
            admin_url(
                'admin.php?page=fieldflow-view-customer&customer_id='
                . $customer_id
                . '&address_updated=1'
            )
        );

        exit;
    }

    public function handleCreateCustomerAddress(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to perform this action.', 'fieldflow')
            );
        }

        check_admin_referer('fieldflow_create_customer_address');

        $customer_id = isset($_POST['customer_id'])
            ? absint($_POST['customer_id'])
            : 0;

        $data = [
            'customer_id' => $customer_id,
            'label' => $this->getPostedValue('label'),
            'address_line_1' => $this->getPostedValue('address_line_1'),
            'address_line_2' => $this->getPostedValue('address_line_2'),
            'city' => $this->getPostedValue('city'),
            'state' => $this->getPostedValue('state'),
            'postal_code' => $this->getPostedValue('postal_code'),
            'country_code' => $this->getPostedValue('country_code'),
            'is_default' => isset($_POST['is_default'])
                ? 1
                : 0,
        ];

        $customer_repository = new CustomerRepository();

        $address_repository = new CustomerAddressRepository();

        $service = new CustomerAddressService(
            $address_repository,
            $customer_repository
        );

        $result = $service->create($data);

        if (is_wp_error($result)) {
            $url = add_query_arg(
                [
                    'page' => 'fieldflow-add-customer-address',
                    'customer_id' => $customer_id,
                    'fieldflow_error' => $result->get_error_message(),
                ],
                admin_url('admin.php')
            );

            wp_safe_redirect($url);
            exit;
        }

        wp_safe_redirect(
            admin_url(
                'admin.php?page=fieldflow-view-customer&customer_id='
                . $customer_id
                . '&address_created=1'
            )
        );

        exit;
    }



    public function handleSetDefaultCustomerAddress(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('You are not allowed to perform this action.');
        }

        $customer_id = absint($_POST['customer_id'] ?? 0);
        $address_id = absint($_POST['address_id'] ?? 0);

        check_admin_referer(
            'fieldflow_set_default_customer_address_' . $address_id
        );

        $customer_repository = new CustomerRepository();
        $address_repository = new CustomerAddressRepository();

        $service = new CustomerAddressService(
            $address_repository,
            $customer_repository
        );

        $result = $service->setDefault($customer_id, $address_id);

        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()));
        }

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'fieldflow-view-customer',
                    'customer_id' => $customer_id,
                    'address_default' => 1,
                ],
                admin_url('admin.php')
            )
        );

        exit;
    }


    public function handleDeleteCustomerAddress(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to perform this action.', 'fieldflow')
            );
        }

        $customer_id = isset($_POST['customer_id'])
            ? absint($_POST['customer_id'])
            : 0;

        $address_id = isset($_POST['address_id'])
            ? absint($_POST['address_id'])
            : 0;

        if ($customer_id <= 0 || $address_id <= 0) {
            wp_die(esc_html__('Invalid customer or address ID.', 'fieldflow'));
        }

        check_admin_referer(
            'fieldflow_delete_customer_address_' . $address_id
        );

        $customer_repository = new CustomerRepository();
        $address_repository = new CustomerAddressRepository();

        $address_service = new CustomerAddressService(
            $address_repository,
            $customer_repository
        );

        $result = $address_service->delete($customer_id, $address_id);

        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()));
        }

        $redirect_url = add_query_arg(
            [
                'page' => 'fieldflow-view-customer',
                'customer_id' => $customer_id,
                'address_deleted' => '1',
            ],
            admin_url('admin.php')
        );

        wp_safe_redirect($redirect_url);
        exit;
    }


    public function renderEditCustomer(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to access this page.', 'fieldflow')
            );
        }

        $customer_id = isset($_GET['customer_id'])
            ? absint($_GET['customer_id'])
            : 0;

        if ($customer_id <= 0) {
            wp_die(esc_html__('Invalid customer ID.', 'fieldflow'));
        }

        $repository = new CustomerRepository();
        $customer = $repository->find($customer_id);

        if (!$customer) {
            wp_die(esc_html__('Customer not found.', 'fieldflow'));
        }

        $back_url = add_query_arg(
            [
                'page' => 'fieldflow-view-customer',
                'customer_id' => $customer_id,
            ],
            admin_url('admin.php')
        );

        echo '<div class="wrap">';

        echo '<h1>' . esc_html__('Edit Customer', 'fieldflow') . '</h1>';

        echo '<p><a href="' . esc_url($back_url) . '" class="button">';
        echo esc_html__('Back to Customer Details', 'fieldflow');
        echo '</a></p>';

        echo '<form method="POST" action="' . esc_url(admin_url('admin-post.php')) . '">';

        echo '<input type="hidden" name="action" value="fieldflow_update_customer">';

        echo '<input type="hidden" name="customer_id" value="' . esc_attr($customer_id) . '">';

        wp_nonce_field('fieldflow_update_customer_' . $customer_id);

        echo '<table class="form-table">';

        // Customer type.
        echo '<tr>';
        echo '<th><label for="customer_type">Customer Type</label></th>';
        echo '<td>';
        echo '<select name="customer_type" id="customer_type" required>';

        echo '<option value="individual" ' . selected(
            $customer->customer_type,
            'individual',
            false
        ) . '>Individual</option>';

        echo '<option value="business" ' . selected(
            $customer->customer_type,
            'business',
            false
        ) . '>Business</option>';

        echo '</select>';
        echo '</td>';
        echo '</tr>';

        // First name.
        echo '<tr>';
        echo '<th><label for="first_name">First Name</label></th>';
        echo '<td><input type="text" name="first_name" id="first_name" class="regular-text" required value="' . esc_attr($customer->first_name) . '"></td>';
        echo '</tr>';

        // Last name.
        echo '<tr>';
        echo '<th><label for="last_name">Last Name</label></th>';
        echo '<td><input type="text" name="last_name" id="last_name" class="regular-text" value="' . esc_attr($customer->last_name) . '"></td>';
        echo '</tr>';

        // Company name.
        echo '<tr>';
        echo '<th><label for="company_name">Company Name</label></th>';
        echo '<td><input type="text" name="company_name" id="company_name" class="regular-text" value="' . esc_attr($customer->company_name ?? '') . '"></td>';
        echo '</tr>';

        // Email.
        echo '<tr>';
        echo '<th><label for="email">Email</label></th>';
        echo '<td><input type="email" name="email" id="email" class="regular-text" value="' . esc_attr($customer->email ?? '') . '"></td>';
        echo '</tr>';

        // Phone.
        echo '<tr>';
        echo '<th><label for="phone">Phone</label></th>';
        echo '<td><input type="text" name="phone" id="phone" class="regular-text" value="' . esc_attr($customer->phone ?? '') . '"></td>';
        echo '</tr>';

        echo '</table>';

        submit_button(
            __('Update Customer', 'fieldflow')
        );

        echo '</form>';

        echo '</div>';
    }


    public function handleUpdateCustomer(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to perform this action.', 'fieldflow')
            );
        }

        $customer_id = isset($_POST['customer_id'])
            ? absint($_POST['customer_id'])
            : 0;

        if ($customer_id <= 0) {
            wp_die(esc_html__('Invalid customer ID.', 'fieldflow'));
        }

        check_admin_referer(
            'fieldflow_update_customer_' . $customer_id
        );

        $customer_repository = new CustomerRepository();
        $customer_service = new CustomerService($customer_repository);

        $result = $customer_service->update(
            $customer_id,
            [
                'customer_type' => $_POST['customer_type'] ?? '',
                'first_name'    => $_POST['first_name'] ?? '',
                'last_name'     => $_POST['last_name'] ?? '',
                'company_name'  => $_POST['company_name'] ?? '',
                'email'         => $_POST['email'] ?? '',
                'phone'         => $_POST['phone'] ?? '',
            ]
        );

        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()));
        }

        $redirect_url = add_query_arg(
            [
                'page' => 'fieldflow-view-customer',
                'customer_id' => $customer_id,
                'customer_updated' => '1',
            ],
            admin_url('admin.php')
        );

        wp_safe_redirect($redirect_url);
        exit;
    }


    public function handleUpdateCustomerStatus(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to perform this action.', 'fieldflow')
            );
        }

        $customer_id = isset($_POST['customer_id'])
            ? absint($_POST['customer_id'])
            : 0;

        $status = isset($_POST['status'])
            ? sanitize_key(wp_unslash($_POST['status']))
            : '';

        if ($customer_id <= 0) {
            wp_die(esc_html__('Invalid customer ID.', 'fieldflow'));
        }

        check_admin_referer(
            'fieldflow_update_customer_status_' . $customer_id
        );

        $customer_repository = new CustomerRepository();
        $customer_service = new CustomerService($customer_repository);

        $result = $customer_service->updateStatus(
            $customer_id,
            $status
        );

        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()));
        }

        $redirect_url = add_query_arg(
            [
                'page' => 'fieldflow-view-customer',
                'customer_id' => $customer_id,
                'status_updated' => '1',
            ],
            admin_url('admin.php')
        );

        wp_safe_redirect($redirect_url);
        exit;
    }

    public function handleCreateService(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to perform this action.',
                    'fieldflow'
                )
            );
        }

        check_admin_referer('fieldflow_create_service');

        $repository = new ServiceRepository();
        $service = new ServiceService($repository);

        $result = $service->create([
            'name' => isset($_POST['name'])
                ? sanitize_text_field(wp_unslash($_POST['name']))
                : '',
            'description' => isset($_POST['description'])
                ? sanitize_textarea_field(wp_unslash($_POST['description']))
                : '',
            'category' => isset($_POST['category'])
                ? sanitize_text_field(wp_unslash($_POST['category']))
                : '',
            'base_price' => isset($_POST['base_price'])
                ? sanitize_text_field(wp_unslash($_POST['base_price']))
                : '',
            'estimated_duration' => isset($_POST['estimated_duration'])
                ? absint($_POST['estimated_duration'])
                : 0,
        ]);

        if (is_wp_error($result)) {
            wp_die(
                esc_html($result->get_error_message()),
                esc_html__('Unable to create service', 'fieldflow'),
                ['response' => 400]
            );
        }

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'fieldflow-services',
                    'service_created' => 1,
                ],
                admin_url('admin.php')
            )
        );

        exit;
    }


    public function handleCreateTechnician(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to perform this action.',
                    'fieldflow'
                )
            );
        }

        check_admin_referer('fieldflow_create_technician');

        $repository = new TechnicianRepository();
        $service = new \FieldFlow\Services\TechnicianService($repository);

        $result = $service->create([
            'first_name' => isset($_POST['first_name'])
                ? sanitize_text_field(wp_unslash($_POST['first_name']))
                : '',
            'last_name' => isset($_POST['last_name'])
                ? sanitize_text_field(wp_unslash($_POST['last_name']))
                : '',
            'email' => isset($_POST['email'])
                ? sanitize_email(wp_unslash($_POST['email']))
                : '',
            'phone' => isset($_POST['phone'])
                ? sanitize_text_field(wp_unslash($_POST['phone']))
                : '',
            'specialization' => isset($_POST['specialization'])
                ? sanitize_textarea_field(wp_unslash($_POST['specialization']))
                : '',
            'user_id' => isset($_POST['user_id'])
                ? absint($_POST['user_id'])
                : 0,
        ]);

        if (is_wp_error($result)) {
            wp_die(
                esc_html($result->get_error_message()),
                esc_html__('Unable to create technician', 'fieldflow'),
                ['response' => 400]
            );
        }

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'fieldflow-technicians',
                    'technician_created' => 1,
                ],
                admin_url('admin.php')
            )
        );

        exit;
    }

    public function handleUpdateTechnician(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to perform this action.');
        }

        $technician_id = absint($_POST['technician_id'] ?? 0);

        if (!$technician_id) {
            wp_die('Invalid technician ID.');
        }

        check_admin_referer(
            'fieldflow_update_technician_' . $technician_id
        );

        $technicians = new TechnicianRepository();
        $service = new \FieldFlow\Services\TechnicianService($technicians);

        $result = $service->update($technician_id, [
            'first_name' => sanitize_text_field($_POST['first_name'] ?? ''),
            'last_name' => sanitize_text_field($_POST['last_name'] ?? ''),
            'email' => sanitize_email($_POST['email'] ?? ''),
            'phone' => sanitize_text_field($_POST['phone'] ?? ''),
            'specialization' => sanitize_textarea_field($_POST['specialization'] ?? ''),
            'user_id' => absint($_POST['user_id'] ?? 0),
        ]);

        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()));
        }

        wp_safe_redirect(
            admin_url('admin.php?page=fieldflow-technicians&technician_updated=1')
        );
        exit;
    }

    public function handleUpdateTechnicianStatus(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to perform this action.');
        }

        $technician_id = absint($_GET['technician_id'] ?? 0);
        $status = sanitize_text_field($_GET['status'] ?? '');

        if (!$technician_id) {
            wp_die('Invalid technician ID.');
        }

        check_admin_referer(
            'fieldflow_update_technician_status_' . $technician_id
        );

        $technicians = new TechnicianRepository();
        $service = new \FieldFlow\Services\TechnicianService($technicians);

        $result = $service->updateStatus($technician_id, $status);

        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()));
        }

        wp_safe_redirect(
            admin_url('admin.php?page=fieldflow-technicians&technician_status_updated=1')
        );
        exit;
    }

    public function handleUpdateService(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to perform this action.',
                    'fieldflow'
                )
            );
        }

        $service_id = isset($_POST['service_id'])
            ? absint($_POST['service_id'])
            : 0;

        if (!$service_id) {
            wp_die(
                esc_html__('Invalid service ID.', 'fieldflow'),
                '',
                ['response' => 400]
            );
        }

        check_admin_referer('fieldflow_update_service_' . $service_id);

        $repository = new ServiceRepository();
        $service = new ServiceService($repository);

        $result = $service->update($service_id, [
            'name' => isset($_POST['name'])
                ? sanitize_text_field(wp_unslash($_POST['name']))
                : '',
            'description' => isset($_POST['description'])
                ? sanitize_textarea_field(wp_unslash($_POST['description']))
                : '',
            'category' => isset($_POST['category'])
                ? sanitize_text_field(wp_unslash($_POST['category']))
                : '',
            'base_price' => isset($_POST['base_price'])
                ? sanitize_text_field(wp_unslash($_POST['base_price']))
                : '',
            'estimated_duration' => isset($_POST['estimated_duration'])
                ? absint($_POST['estimated_duration'])
                : 0,
        ]);

        if (is_wp_error($result)) {
            wp_die(
                esc_html($result->get_error_message()),
                esc_html__('Unable to update service', 'fieldflow'),
                ['response' => 400]
            );
        }

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'fieldflow-services',
                    'service_updated' => 1,
                ],
                admin_url('admin.php')
            )
        );

        exit;
    }

    public function handleUpdateServiceStatus(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have permission to perform this action.',
                    'fieldflow'
                )
            );
        }

        $service_id = isset($_GET['service_id'])
            ? absint($_GET['service_id'])
            : 0;

        $status = isset($_GET['status'])
            ? sanitize_key(wp_unslash($_GET['status']))
            : '';

        if (!$service_id) {
            wp_die(
                esc_html__('Invalid service ID.', 'fieldflow'),
                '',
                ['response' => 400]
            );
        }

        check_admin_referer(
            'fieldflow_update_service_status_' . $service_id
        );

        $repository = new ServiceRepository();
        $service = new ServiceService($repository);

        $result = $service->updateStatus($service_id, $status);

        if (is_wp_error($result)) {
            wp_die(
                esc_html($result->get_error_message()),
                esc_html__('Unable to update service status', 'fieldflow'),
                ['response' => 400]
            );
        }

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'fieldflow-services',
                    'service_status_updated' => 1,
                ],
                admin_url('admin.php')
            )
        );

        exit;
    }


    public function renderNotifications(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'fieldflow'));
        }

        $repository = new NotificationRepository();

        $status = isset($_GET['status'])
            ? sanitize_key(wp_unslash($_GET['status']))
            : '';

        $type = isset($_GET['type'])
            ? sanitize_key(wp_unslash($_GET['type']))
            : '';

        $per_page = 20;

        $current_page = isset($_GET['paged'])
            ? max(1, absint($_GET['paged']))
            : 1;

        $total_notifications = $repository->count($status, $type);

        $total_pages = (int) ceil($total_notifications / $per_page);

        if ($total_pages > 0 && $current_page > $total_pages) {
            $current_page = $total_pages;
        }

        $notifications = $repository->paginate(
            $current_page,
            $per_page,
            $status,
            $type
        );

        echo '<div class="wrap">';
        echo '<h1>Notifications</h1>';

        echo '<form method="get">';
        echo '<input type="hidden" name="page" value="fieldflow-notifications">';

        echo '<select name="status">';
        echo '<option value="">All statuses</option>';

        foreach (['sent', 'failed', 'pending', 'skipped'] as $option) {
            printf(
                '<option value="%1$s" %2$s>%3$s</option>',
                esc_attr($option),
                selected($status, $option, false),
                esc_html(ucfirst($option))
            );
        }

        echo '</select> ';

        echo '<select name="type">';
        echo '<option value="">All notification types</option>';

        $types = [
            'booking_confirmation',
            'booking_cancellation',
            'job_completed',
            'admin_booking_notification',
            'technician_assignment',
            'customer_assignment',
        ];

        foreach ($types as $option) {
            printf(
                '<option value="%1$s" %2$s>%3$s</option>',
                esc_attr($option),
                selected($type, $option, false),
                esc_html(ucwords(str_replace('_', ' ', $option)))
            );
        }

        echo '</select> ';

        submit_button('Filter', 'secondary', 'filter_action', false);

        echo ' <a class="button" href="' .
            esc_url(admin_url('admin.php?page=fieldflow-notifications')) .
            '">Reset</a>';

        echo '</form>';

        echo '<p>Total notifications: ' . esc_html((string) $total_notifications) . '</p>';

        echo '<table class="widefat fixed striped">';
        echo '<thead><tr>';
        echo '<th>ID</th>';
        echo '<th>Booking</th>';
        echo '<th>Recipient</th>';
        echo '<th>Type</th>';
        echo '<th>Subject</th>';
        echo '<th>Status</th>';
        echo '<th>Error</th>';
        echo '<th>Date</th>';
        echo '</tr></thead><tbody>';

        if (empty($notifications)) {
            echo '<tr><td colspan="8">No notifications found.</td></tr>';
        } else {
            foreach ($notifications as $notification) {
                $details_url = add_query_arg(
                    [
                        'page' => 'fieldflow-view-notification',
                        'id' => absint($notification->id),
                    ],
                    admin_url('admin.php')
                );

                echo '<tr>';

                echo '<td><a href="' . esc_url($details_url) . '">';
                echo esc_html((string) $notification->id);
                echo '</a></td>';

                echo '<td>' . esc_html((string) ($notification->booking_id ?? '—')) . '</td>';
                echo '<td>' . esc_html($notification->recipient_email) . '</td>';
                echo '<td>' . esc_html(ucwords(str_replace('_', ' ', $notification->notification_type))) . '</td>';
                echo '<td>' . esc_html($notification->subject) . '</td>';

                $status_colors = [
                    'sent' => '#00a32a',
                    'failed' => '#d63638',
                    'pending' => '#dba617',
                    'skipped' => '#646970',
                    'processing' => '#2271b1',
                    'retried' => '#00a32a',
                ];

                $status_color = $status_colors[$notification->status] ?? '#646970';

                echo '<td>';
                echo '<span style="display:inline-block;padding:4px 9px;border-radius:12px;color:#fff;background:' .
                    esc_attr($status_color) . ';font-size:12px;font-weight:600;">';
                echo esc_html(ucfirst($notification->status));
                echo '</span>';
                echo '</td>';

                echo '<td>' . esc_html($notification->error_message ?: '—') . '</td>';
                echo '<td>' . esc_html($notification->created_at) . '</td>';

                echo '</tr>';
            }
        }

        echo '</tbody></table>';

        if ($total_pages > 1) {
            $pagination_base = add_query_arg(
                [
                    'page' => 'fieldflow-notifications',
                    'status' => $status,
                    'type' => $type,
                    'paged' => '%#%',
                ],
                admin_url('admin.php')
            );

            echo '<div style="margin-top:20px;">';

            echo wp_kses_post(paginate_links([
                'base' => $pagination_base,
                'format' => '',
                'current' => $current_page,
                'total' => $total_pages,
                'prev_text' => '&laquo; Previous',
                'next_text' => 'Next &raquo;',
                'type' => 'plain',
            ]));

            echo '</div>';
        }

        echo '</div>';
    }

    /**
     * Handle notification retry requests.
     */
    public function handleRetryNotification(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to perform this action.', 'fieldflow'));
        }

        $notification_id = isset($_POST['notification_id'])
            ? absint($_POST['notification_id'])
            : 0;

        if (!$notification_id) {
            wp_die(esc_html__('Invalid notification ID.', 'fieldflow'));
        }

        check_admin_referer(
            'fieldflow_retry_notification_' . $notification_id
        );

        $service = new NotificationService(
            new BookingRepository(),
            new CustomerRepository(),
            new TechnicianRepository()
        );

        $success = $service->retryNotification($notification_id);

        $redirect_url = add_query_arg(
            [
                'page' => 'fieldflow-view-notification',
                'id' => $notification_id,
                'retry' => $success ? 'success' : 'failed',
            ],
            admin_url('admin.php')
        );

        wp_safe_redirect($redirect_url);
        exit;
    }

    public function renderViewNotification(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'fieldflow'));
        }

        $notification_id = isset($_GET['id'])
            ? absint($_GET['id'])
            : 0;

        if (!$notification_id) {
            wp_die(esc_html__('Invalid notification ID.', 'fieldflow'));
        }

        $repository = new NotificationRepository();
        $notification = $repository->find($notification_id);

        if (!$notification) {
            wp_die(esc_html__('Notification not found.', 'fieldflow'));
        }

        echo '<div class="wrap">';
        echo '<h1>Notification Details</h1>';

        if (isset($_GET['retry'])) {
            $retry_status = sanitize_key(wp_unslash($_GET['retry']));

            if ($retry_status === 'success') {
                echo '<div class="notice notice-success is-dismissible"><p>';
                echo 'Notification retry was successful.';
                echo '</p></div>';
            } elseif ($retry_status === 'failed') {
                echo '<div class="notice notice-error"><p>';
                echo 'Notification retry failed. Check the notification logs.';
                echo '</p></div>';
            }
        }

        echo '<table class="widefat striped" style="max-width:900px;">';
        echo '<tbody>';

        $fields = [
            'ID' => $notification->id,
            'Booking ID' => $notification->booking_id ?? '—',
            'Recipient' => $notification->recipient_email,
            'Notification Type' => ucwords(str_replace('_', ' ', $notification->notification_type)),
            'Subject' => $notification->subject,
            'Status' => ucfirst($notification->status),
            'Error Message' => $notification->error_message ?: '—',
            'Created At' => $notification->created_at,
        ];

        foreach ($fields as $label => $value) {
            echo '<tr>';
            echo '<th style="width:200px;">' . esc_html($label) . '</th>';
            echo '<td>' . esc_html((string) $value) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

        if ($notification->status === 'failed') {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';

            echo '<input type="hidden" name="action" value="fieldflow_retry_notification">';
            echo '<input type="hidden" name="notification_id" value="' . esc_attr((string) $notification_id) . '">';

            wp_nonce_field('fieldflow_retry_notification_' . $notification_id);

            echo '<p>';
            echo '<button type="submit" class="button button-primary">';
            echo 'Retry Notification';
            echo '</button>';
            echo '</p>';

            echo '</form>';
        }

        echo '<p><a class="button" href="' .
            esc_url(admin_url('admin.php?page=fieldflow-notifications')) .
            '">Back to Notifications</a></p>';

        echo '</div>';
    }


}
