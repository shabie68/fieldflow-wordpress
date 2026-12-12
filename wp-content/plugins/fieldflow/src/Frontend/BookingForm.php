<?php

namespace FieldFlow\Frontend;

use FieldFlow\Repositories\CustomerRepository;
use FieldFlow\Repositories\CustomerAddressRepository;
use FieldFlow\Repositories\ServiceRepository;
use FieldFlow\Repositories\BookingRepository;
use FieldFlow\Services\BookingService;
use FieldFlow\Services\NotificationService;

defined('ABSPATH') || exit;

final class BookingForm
{
    public function register(): void
    {
        add_shortcode('fieldflow_booking', [$this, 'render']);

        add_action(
            'admin_post_nopriv_fieldflow_frontend_booking',
            [$this, 'handleSubmission']
        );

        add_action(
            'admin_post_fieldflow_frontend_booking',
            [$this, 'handleSubmission']
        );
    }

    public function render(): string
    {
        $services = (new ServiceRepository())->getActiveServices();

        if (empty($services)) {
            return '<p>No services are currently available.</p>';
        }

        $user_id = get_current_user_id();
        $customer = $user_id
            ? (new CustomerRepository())->findByUserId($user_id)
            : null;

        $addresses = $customer && $customer->status === 'active'
            ? (new CustomerAddressRepository())->findByCustomerId((int) $customer->id)
            : [];

        ob_start();
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="fieldflow-booking-form">

            <input type="hidden" name="action" value="fieldflow_frontend_booking">

            <?php wp_nonce_field('fieldflow_frontend_booking', 'fieldflow_nonce'); ?>

            <h3>Book a Service</h3>

            <div class="form-section">
                <div class="section-title">Service Details</div>
                <p>
                    <label>Service <span class="required">*</span></label>
                    <select name="service_id" required>
                        <option value="">Select a service</option>
                        <?php foreach ($services as $service) : ?>
                            <option value="<?php echo esc_attr($service->id); ?>">
                                <?php echo esc_html($service->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>
            </div>

            <?php if ($customer && $customer->status === 'active') : ?>

                <input type="hidden" name="customer_id" value="<?php echo esc_attr($customer->id); ?>">

                <div class="form-section">
                    <div class="section-title">Select Address</div>
                    <p>
                        <label>Address <span class="required">*</span></label>
                        <select name="customer_address_id" required>
                            <option value="">Select an address</option>
                            <?php foreach ($addresses as $address) : ?>
                                <option value="<?php echo esc_attr($address->id); ?>">
                                    <?php echo esc_html($address->label . ' - ' . $address->address_line_1 . ', ' . $address->city); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </p>
                </div>

            <?php else : ?>

                <div class="form-section">
                    <div class="section-title">Customer Information</div>
                    <p>
                        <label>First name <span class="required">*</span></label>
                        <input type="text" name="first_name" required placeholder="Enter your first name">
                    </p>

                    <p>
                        <label>Last name</label>
                        <input type="text" name="last_name" placeholder="Enter your last name">
                    </p>

                    <p>
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" required placeholder="your.email@example.com">
                    </p>

                    <p>
                        <label>Phone <span class="required">*</span></label>
                        <input type="text" name="phone" required placeholder="+1 (555) 123-4567">
                    </p>
                </div>

                <div class="form-section">
                    <div class="section-title">Address Information</div>
                    <p>
                        <label>Address <span class="required">*</span></label>
                        <input type="text" name="address_line_1" required placeholder="Street address">
                    </p>

                    <p>
                        <label>City <span class="required">*</span></label>
                        <input type="text" name="city" required placeholder="City">
                    </p>

                    <p>
                        <label>Country code <span class="required">*</span></label>
                        <input type="text" name="country_code" value="PK" maxlength="2" required placeholder="PK">
                    </p>
                </div>

            <?php endif; ?>

            <div class="form-divider">
                <span>Booking Preferences</span>
            </div>

            <div class="form-section">
                <div class="section-title">Preferred Schedule</div>
                <p>
                    <label>Preferred date <span class="required">*</span></label>
                    <input type="date" name="requested_date" min="<?php echo esc_attr(current_time('Y-m-d')); ?>" required>
                </p>

                <p>
                    <label>Preferred time</label>
                    <input type="time" name="requested_time">
                </p>
            </div>

            <div class="form-section">
                <div class="section-title">Additional Information</div>
                <p>
                    <label>Additional notes</label>
                    <textarea name="customer_notes" placeholder="Any special instructions or notes for your service..."></textarea>
                </p>
            </div>

            <button type="submit">Complete Booking</button>

        </form>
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

            if ($customers->findByEmail($email)) {
                wp_die(
                    'An account with this email already exists. Please log in or contact our team.'
                );
            }

            $customer_id = $customers->create([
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