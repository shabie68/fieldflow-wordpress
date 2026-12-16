<?php

namespace FieldFlow\Frontend;

use FieldFlow\Repositories\CustomerRepository;
use FieldFlow\Repositories\CustomerAddressRepository;
use FieldFlow\Repositories\ServiceRepository;
use FieldFlow\Repositories\BookingRepository;
use FieldFlow\Services\BookingService;
use FieldFlow\Services\NotificationService;
use FieldFlow\Services\SettingsService;

defined('ABSPATH') || exit;

final class BookingForm
{
    public function register(): void
    {
        add_shortcode('fieldflow_booking', [$this, 'render']);

        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);

        add_action(
            'admin_post_nopriv_fieldflow_frontend_booking',
            [$this, 'handleSubmission']
        );

        add_action(
            'admin_post_fieldflow_frontend_booking',
            [$this, 'handleSubmission']
        );
    }

    public function enqueueAssets(): void
    {
        if (!is_singular()) {
            return;
        }

        global $post;

        if (!$post || !has_shortcode($post->post_content, 'fieldflow_booking')) {
            return;
        }

        wp_enqueue_script(
            'fieldflow-frontend-booking',
            plugins_url('../../assets/js/frontend-booking.js', __FILE__),
            [],
            FIELDFLOW_VERSION,
            true
        );
    }


    public function render(): string
    {
        $services = (new ServiceRepository())->getActiveServices();
        $currency_code = SettingsService::get('currency_code') ?: 'PKR';

        if (empty($services)) {
            return '<p>No services are currently available.</p>';
        }

        $user_id = get_current_user_id();

        $customer = $user_id
            ? (new CustomerRepository())->findByUserId($user_id)
            : null;

        $wp_user = $user_id ? get_userdata($user_id) : false;

        $addresses = $customer && $customer->status === 'active'
            ? (new CustomerAddressRepository())->findByCustomerId((int) $customer->id)
            : [];

        ob_start();
        ?>
        <div class="ff-booking-layout">
            <div class="ff-booking-main">
                <form method="post"
                    action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                    class="fieldflow-booking-form">

                    <input type="hidden" name="action" value="fieldflow_frontend_booking">

                    <?php wp_nonce_field('fieldflow_frontend_booking', 'fieldflow_nonce'); ?>

                    <div class="ff-booking-header">
                        <h2>Complete Your Booking</h2>
                        <p>Follow the steps below to schedule your service.</p>
                    </div>

                    <div class="ff-booking-progress" aria-label="Booking progress">
                        <div class="ff-progress-step is-active" data-step-indicator="1">
                            <span>1</span>
                            <small>Select Service</small>
                        </div>
                        <div class="ff-progress-step" data-step-indicator="2">
                            <span>2</span>
                            <small>Customer Info</small>
                        </div>
                        <div class="ff-progress-step" data-step-indicator="3">
                            <span>3</span>
                            <small>Schedule</small>
                        </div>
                        <div class="ff-progress-step" data-step-indicator="4">
                            <span>4</span>
                            <small>Review</small>
                        </div>
                    </div>

                    <!-- Step 1: Service -->
                    <div class="ff-booking-step is-active" data-booking-step="1">

                        <div class="ff-step-heading">
                            <h3>Select Your Service</h3>
                            <p>Choose the service you need to get started.</p>
                        </div>

                        <div class="form-section">
                            <div class="section-title">Service Details</div>

                            <p>
                                <label for="ff-booking-service">
                                    Service <span class="required">*</span>
                                </label>

                                <select name="service_id" id="ff-booking-service" required>
                                    <option value="">Select a service</option>

                                    <?php foreach ($services as $service) : ?>
                                        <option value="<?php echo esc_attr($service->id); ?>">
                                            <?php echo esc_html($service->name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </p>
                        </div>

                        <div class="ff-step-actions">
                            <button type="button" class="ff-booking-next">
                                Continue to Customer Information
                            </button>
                        </div>

                    </div>

                    <!-- Step 2: Customer and address -->
                    <div class="ff-booking-step" data-booking-step="2">

                        <div class="ff-step-heading">
                            <h3>Your Information</h3>
                            <p>Tell us who you are and where the service is needed.</p>
                        </div>

                        <?php if ($customer && $customer->status === 'active') : ?>

                            <input type="hidden"
                                name="customer_id"
                                value="<?php echo esc_attr($customer->id); ?>">

                            <div class="form-section">
                                <div class="section-title">Select Address</div>

                                <p>
                                    <label for="ff-customer-address">
                                        Address <span class="required">*</span>
                                    </label>

                                    <select name="customer_address_id"
                                            id="ff-customer-address"
                                            required>
                                        <option value="">Select an address</option>

                                        <?php foreach ($addresses as $address) : ?>
                                            <option value="<?php echo esc_attr($address->id); ?>">
                                                <?php
                                                echo esc_html(
                                                    $address->label . ' - ' .
                                                    $address->address_line_1 . ', ' .
                                                    $address->city
                                                );
                                                ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </p>
                            </div>

                        <?php else : ?>

                            <div class="form-section">
                                <div class="section-title">Customer Information</div>

                                <p>
                                    <label for="ff-first-name">
                                        First name <span class="required">*</span>
                                    </label>
                                    <input type="text"
                                        id="ff-first-name"
                                        name="first_name"
                                        value="<?php echo esc_attr($wp_user ? $wp_user->first_name : ''); ?>"
                                        required
                                        placeholder="Enter your first name">
                                </p>

                                <p>
                                    <label for="ff-last-name">Last name</label>
                                    <input type="text"
                                        id="ff-last-name"
                                        name="last_name"
                                        value="<?php echo esc_attr($wp_user ? $wp_user->last_name : ''); ?>"
                                        placeholder="Enter your last name">
                                </p>

                                <p>
                                    <label for="ff-email">
                                        Email <span class="required">*</span>
                                    </label>
                                    <input type="email"
                                        id="ff-email"
                                        name="email"
                                        value="<?php echo esc_attr($wp_user ? $wp_user->user_email : ''); ?>"
                                        required
                                        placeholder="your.email@example.com">
                                </p>

                                <p>
                                    <label for="ff-phone">
                                        Phone <span class="required">*</span>
                                    </label>
                                    <input type="text"
                                        id="ff-phone"
                                        name="phone"
                                        required
                                        placeholder="+92 300 1234567">
                                </p>
                            </div>

                            <div class="form-section">
                                <div class="section-title">Address Information</div>

                                <p>
                                    <label for="ff-address-line">
                                        Address <span class="required">*</span>
                                    </label>
                                    <input type="text"
                                        id="ff-address-line"
                                        name="address_line_1"
                                        required
                                        placeholder="Street address">
                                </p>

                                <p>
                                    <label for="ff-city">
                                        City <span class="required">*</span>
                                    </label>
                                    <input type="text"
                                        id="ff-city"
                                        name="city"
                                        required
                                        placeholder="City">
                                </p>

                                <p>
                                    <label for="ff-country-code">
                                        Country code <span class="required">*</span>
                                    </label>
                                    <input type="text"
                                        id="ff-country-code"
                                        name="country_code"
                                        value="PK"
                                        maxlength="2"
                                        required
                                        placeholder="PK">
                                </p>
                            </div>

                        <?php endif; ?>

                        <div class="ff-step-actions">
                            <button type="button" class="ff-booking-back">
                                Back
                            </button>
                            <button type="button" class="ff-booking-next">
                                Continue to Schedule
                            </button>
                        </div>

                    </div>

                    <!-- Step 3: Schedule -->
                    <div class="ff-booking-step" data-booking-step="3">

                        <div class="ff-step-heading">
                            <h3>Schedule Your Appointment</h3>
                            <p>Choose your preferred date and time.</p>
                        </div>

                        <div class="form-section">
                            <div class="section-title">Preferred Schedule</div>

                            <p>
                                <label for="ff-requested-date">
                                    Preferred date <span class="required">*</span>
                                </label>
                                <input type="date"
                                    id="ff-requested-date"
                                    name="requested_date"
                                    min="<?php echo esc_attr(current_time('Y-m-d')); ?>"
                                    required>
                            </p>

                            <p>
                                <label for="ff-requested-time">Preferred time</label>
                                <input type="time"
                                    id="ff-requested-time"
                                    name="requested_time">
                            </p>
                        </div>

                        <div class="form-section">
                            <div class="section-title">Additional Information</div>

                            <p>
                                <label for="ff-customer-notes">Additional notes</label>
                                <textarea id="ff-customer-notes"
                                        name="customer_notes"
                                        placeholder="Any special instructions or notes for your service..."></textarea>
                            </p>
                        </div>

                        <div class="ff-step-actions">
                            <button type="button" class="ff-booking-back">
                                Back
                            </button>
                            <button type="button" class="ff-booking-next">
                                Review Booking
                            </button>
                        </div>

                    </div>

                    <!-- Step 4: Review -->
                    <div class="ff-booking-step" data-booking-step="4">

                        <div class="ff-step-heading">
                            <h3>Review Your Booking</h3>
                            <p>Please check your details before confirming.</p>
                        </div>

                        <div class="ff-booking-review">
                            <div class="ff-review-section">
                                <h4>Selected Service</h4>
                                <p data-review-service>Please select a service.</p>
                            </div>

                            <div class="ff-review-section">
                                <h4>Customer and Address</h4>
                                <p data-review-customer>Customer details will appear here.</p>
                            </div>

                            <div class="ff-review-section">
                                <h4>Appointment</h4>
                                <p data-review-schedule>Appointment details will appear here.</p>
                            </div>
                        </div>

                        <div class="ff-step-actions">
                            <button type="button" class="ff-booking-back">
                                Back
                            </button>

                            <button type="submit">
                                Confirm Booking
                            </button>
                        </div>

                    </div>

                </form>
            </div>

            <aside class="ff-booking-summary"
                aria-live="polite"
                data-currency-code="<?php echo esc_attr($currency_code); ?>">
                <h3>Order Summary</h3>

                <div class="ff-summary-service">
                    <span>Selected service</span>
                    <strong data-summary-service>Select a service</strong>
                </div>

                <div class="ff-summary-duration">
                    <span>Estimated duration</span>
                    <strong data-summary-duration>—</strong>
                </div>

                <div class="ff-summary-price">
                    <span>Service charge</span>
                    <strong data-summary-price>
                        <?php echo esc_html($currency_code); ?> 0.00
                    </strong>
                </div>

                <div class="ff-summary-total">
                    <span>Total payable</span>
                    <strong data-summary-total>
                        <?php echo esc_html($currency_code); ?> 0.00
                    </strong>
                </div>

                <p class="ff-summary-reassurance">
                    Your booking details are submitted securely.
                </p>
            </aside>
        </div>
        <?php

        return (string) ob_get_clean();
    }



    public function handleSubmission(): void
    {
        if (
            !isset($_POST['fieldflow_nonce']) ||
            !wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['fieldflow_nonce'])),
                'fieldflow_frontend_booking'
            )
        ) {
            wp_die('Invalid booking request.');
        }

        $customers = new CustomerRepository();
        $addresses = new CustomerAddressRepository();

        $user_id = get_current_user_id();
        $customer = $user_id
            ? $customers->findByUserId($user_id)
            : null;

        if ($customer && $customer->status !== 'active') {
            wp_die('Your customer account is inactive. Please contact our team.');
        }

        $service_id = absint($_POST['service_id'] ?? 0);
        $requested_date = sanitize_text_field(
            wp_unslash($_POST['requested_date'] ?? '')
        );
        $requested_time = sanitize_text_field(
            wp_unslash($_POST['requested_time'] ?? '')
        );
        $customer_notes = sanitize_textarea_field(
            wp_unslash($_POST['customer_notes'] ?? '')
        );

        if (!$service_id || $requested_date === '') {
            wp_die('Please select a service and preferred date.');
        }

        if ($customer) {
            $customer_id = (int) $customer->id;
            $address_id = absint($_POST['customer_address_id'] ?? 0);

            $customer_addresses = $addresses->findByCustomerId($customer_id);
            $valid_address_ids = array_map(
                static fn($address) => (int) $address->id,
                $customer_addresses
            );

            if (!$address_id || !in_array($address_id, $valid_address_ids, true)) {
                wp_die('Please select a valid saved address.');
            }
        } else {
            $first_name = sanitize_text_field(
                wp_unslash($_POST['first_name'] ?? '')
            );
            $last_name = sanitize_text_field(
                wp_unslash($_POST['last_name'] ?? '')
            );
            $email = sanitize_email(
                wp_unslash($_POST['email'] ?? '')
            );
            $phone = sanitize_text_field(
                wp_unslash($_POST['phone'] ?? '')
            );
            $address_line_1 = sanitize_text_field(
                wp_unslash($_POST['address_line_1'] ?? '')
            );
            $city = sanitize_text_field(
                wp_unslash($_POST['city'] ?? '')
            );
            $country_code = strtoupper(
                sanitize_text_field(
                    wp_unslash($_POST['country_code'] ?? '')
                )
            );

            if (
                $first_name === '' ||
                !is_email($email) ||
                $phone === '' ||
                $address_line_1 === '' ||
                $city === '' ||
                !preg_match('/^[A-Z]{2}$/', $country_code)
            ) {
                wp_die('Please provide valid customer, contact, and address details.');
            }

            // Prevent duplicate guest customer records.
            if (!$user_id && $customers->findByEmail($email)) {
                wp_die(
                    'An account with this email already exists. Please log in or contact our team.'
                );
            }


            $customer_id = $customers->create([
                'user_id' => $user_id ?: null,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email,
                'phone' => $phone,
            ]);

            if (!$customer_id) {
                wp_die('Unable to create customer record.');
            }

            $address_id = $addresses->create([
                'customer_id' => $customer_id,
                'label' => 'Home',
                'address_line_1' => $address_line_1,
                'city' => $city,
                'country_code' => $country_code,
                'is_default' => 1,
            ]);

            if (!$address_id) {
                $customers->delete((int) $customer_id);

                wp_die('Unable to save address. Please contact our team.');
            }
        }

        $booking_repository = new BookingRepository();

        $booking_service = new BookingService(
            $booking_repository,
            $customers,
            $addresses,
            new ServiceRepository()
        );

        $result = $booking_service->create([
            'customer_id' => $customer_id,
            'customer_address_id' => $address_id,
            'service_id' => $service_id,
            'requested_date' => $requested_date,
            'requested_time' => $requested_time,
            'customer_notes' => $customer_notes,
        ]);

        if (is_wp_error($result)) {
            if (!$customer) {
                $addresses->delete((int) $address_id);
                $customers->delete((int) $customer_id);
            }

            wp_die(esc_html($result->get_error_message()));
        }

        // Send booking notifications.
        $notifications = new NotificationService(
            $booking_repository,
            $customers
        );

        $notifications->sendBookingConfirmation((int) $result);
        $notifications->sendAdminBookingNotification((int) $result);

        // Generate a private confirmation token.
        $token = BookingConfirmation::createToken((int) $result);

        $confirmation_page = get_page_by_path('booking-confirmation');

        if (!$confirmation_page) {
            wp_die('Please create the Booking Confirmation page first.');
        }

        $confirmation_url = add_query_arg(
            'token',
            $token,
            get_permalink($confirmation_page)
        );

        wp_safe_redirect($confirmation_url);
        exit;
    }

}