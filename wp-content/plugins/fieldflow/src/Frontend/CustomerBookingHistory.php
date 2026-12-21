<?php

namespace FieldFlow\Frontend;

use FieldFlow\Repositories\BookingRepository;
use FieldFlow\Repositories\CustomerRepository;

defined('ABSPATH') || exit;

final class CustomerBookingHistory
{
    private const PER_PAGE = 10;

    public function register(): void
    {
        add_shortcode(
            'fieldflow_customer_bookings',
            [$this, 'render']
        );

        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);

        add_action(
            'admin_post_nopriv_fieldflow_guest_booking_lookup',
            [$this, 'handleGuestBookingLookup']
        );

        add_action(
            'admin_post_fieldflow_guest_booking_lookup',
            [$this, 'handleGuestBookingLookup']
        );
    }

    public function enqueueAssets(): void
    {
        if (!is_singular()) {
            return;
        }

        global $post;

        if (
            $post instanceof \WP_Post &&
            has_shortcode($post->post_content, 'fieldflow_customer_bookings')
        ) {
            wp_enqueue_style(
                'fieldflow-frontend',
                plugins_url('../../assets/css/frontend.css', __FILE__),
                [],
                '1.0.0'
            );
        }
    }

    /**
     * Handle guest booking lookup submissions.
     */
    public function handleGuestBookingLookup(): void
    {
        $redirect_url = isset($_POST['redirect_to'])
            ? esc_url_raw(wp_unslash($_POST['redirect_to']))
            : home_url('/');

        $redirect_url = wp_validate_redirect(
            $redirect_url,
            home_url('/')
        );

        $failure_url = add_query_arg(
            'ff_guest_lookup',
            'invalid',
            $redirect_url
        );

        // Verify the form nonce.
        $nonce = isset($_POST['fieldflow_guest_booking_nonce'])
            ? sanitize_text_field(
                wp_unslash($_POST['fieldflow_guest_booking_nonce'])
            )
            : '';

        if (
            !$nonce ||
            !wp_verify_nonce($nonce, 'fieldflow_guest_booking_lookup')
        ) {
            wp_safe_redirect($failure_url);
            exit;
        }

        // Rate limit lookup attempts by the visitor's IP address.
        $ip_address = isset($_SERVER['REMOTE_ADDR'])
            ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']))
            : 'unknown';

        $rate_key = 'fieldflow_guest_lookup_rate_' .
            hash_hmac('sha256', $ip_address, wp_salt('auth'));

        $attempts = (int) get_transient($rate_key);

        if ($attempts >= 5) {
            wp_safe_redirect($failure_url);
            exit;
        }

        set_transient(
            $rate_key,
            $attempts + 1,
            15 * MINUTE_IN_SECONDS
        );

        // Validate submitted details.
        $booking_number = isset($_POST['booking_number'])
            ? trim(sanitize_text_field(wp_unslash($_POST['booking_number'])))
            : '';

        $phone = isset($_POST['phone'])
            ? trim(sanitize_text_field(wp_unslash($_POST['phone'])))
            : '';

        if (
            $booking_number === '' ||
            $phone === '' ||
            strlen($booking_number) > 50 ||
            strlen($phone) > 30
        ) {
            wp_safe_redirect($failure_url);
            exit;
        }

        // Verify the booking number and phone number together.
        $booking = (new BookingRepository())
            ->findGuestBookingByNumberAndPhone(
                $booking_number,
                $phone
            );

        if (!$booking) {
            wp_safe_redirect($failure_url);
            exit;
        }

        // Store only the limited booking information returned by the repository.
        $token = wp_generate_password(40, false, false);

        set_transient(
            'fieldflow_guest_lookup_result_' . hash('sha256', $token),
            $booking,
            5 * MINUTE_IN_SECONDS
        );

        $success_url = add_query_arg(
            'ff_guest_result',
            $token,
            $redirect_url
        );

        wp_safe_redirect($success_url);
        exit;
    }


    public function render(): string
    {
        if (!is_user_logged_in()) {
            return $this->renderGuestAccess();
        }

        $customer = (new CustomerRepository())->findByUserId(
            get_current_user_id()
        );

        if (!$customer) {
            return $this->renderGuestAccess(false);
        }

        $customer_id = (int) $customer->id;
        $bookings_repository = new BookingRepository();

        $allowed_filters = [
            'pending',
            'confirmed',
            'completed',
        ];

        $status_filter = sanitize_key(
            wp_unslash($_GET['ff_booking_status'] ?? '')
        );

        if (!in_array($status_filter, $allowed_filters, true)) {
            $status_filter = '';
        }

        $requested_booking_id = absint(
            wp_unslash($_GET['ff_booking_id'] ?? 0)
        );

        if ($requested_booking_id > 0) {
            $booking = $bookings_repository->findByIdAndCustomerId(
                $requested_booking_id,
                $customer_id
            );

            if (!$booking) {
                return '<div class="fieldflow-empty">Booking not found. It may not exist or may not belong to your account.</div>';
            }

            return $this->renderBookingDetails(
                $booking,
                $status_filter
            );
        }

        $summary = $bookings_repository->getCustomerBookingSummary(
            $customer_id
        );

        $total = (int) ($summary->total_bookings ?? 0);
        $pending = (int) ($summary->pending_bookings ?? 0);
        $completed = (int) ($summary->completed_bookings ?? 0);

        $page = max(1, absint($_GET['ff_bookings_page'] ?? 1));

        $filtered_total = $bookings_repository->countByCustomerId(
            $customer_id,
            $status_filter
        );

        $total_pages = (int) ceil($filtered_total / self::PER_PAGE);

        if ($total_pages > 0) {
            $page = min($page, $total_pages);
        }

        $bookings = $bookings_repository->paginateByCustomerId(
            $customer_id,
            $page,
            self::PER_PAGE,
            $status_filter
        );

        $filters = [
            '' => 'All',
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'completed' => 'Completed',
        ];

        $base_url = remove_query_arg([
            'ff_bookings_page',
            'ff_booking_status',
        ]);

        ob_start();
        ?>

        <div class="fieldflow-customer-bookings">

            <div class="fieldflow-bookings-header">
                <div>
                    <h2>My Bookings</h2>
                    <p>View and track your service requests.</p>
                </div>

                <span class="fieldflow-bookings-count">
                    <?php echo esc_html(number_format_i18n($total)); ?>
                    <?php echo esc_html(_n('Booking', 'Bookings', $total, 'fieldflow')); ?>
                </span>
            </div>

            <div class="fieldflow-bookings-summary">

                <div class="fieldflow-summary-card">
                    <span>Total Bookings</span>
                    <strong><?php echo esc_html(number_format_i18n($total)); ?></strong>
                </div>

                <div class="fieldflow-summary-card">
                    <span>Pending</span>
                    <strong><?php echo esc_html(number_format_i18n($pending)); ?></strong>
                </div>

                <div class="fieldflow-summary-card">
                    <span>Completed</span>
                    <strong><?php echo esc_html(number_format_i18n($completed)); ?></strong>
                </div>

            </div>

            <div class="fieldflow-bookings-toolbar">

                <nav class="fieldflow-booking-filters"
                    aria-label="Filter bookings">

                    <?php foreach ($filters as $filter => $label) : ?>

                        <?php
                        $filter_url = $filter === ''
                            ? $base_url
                            : add_query_arg('ff_booking_status', $filter, $base_url);

                        $is_active = $status_filter === $filter;
                        ?>

                        <a
                            href="<?php echo esc_url($filter_url); ?>"
                            class="<?php echo $is_active ? 'active' : ''; ?>"
                            <?php echo $is_active ? 'aria-current="page"' : ''; ?>
                        >
                            <?php echo esc_html($label); ?>
                        </a>

                    <?php endforeach; ?>

                </nav>

                <a class="fieldflow-book-another"
                href="<?php echo esc_url(home_url('/book-a-service/')); ?>">
                    + Book Another Service
                </a>

            </div>

            <?php if (empty($bookings)) : ?>

                <div class="fieldflow-empty">
                    <?php if ($status_filter !== '') : ?>
                        No <?php echo esc_html(str_replace('_', ' ', $status_filter)); ?> bookings found.
                    <?php else : ?>
                        You haven't made any bookings yet.
                    <?php endif; ?>

                    <a href="<?php echo esc_url(home_url('/book-a-service/')); ?>">
                        Book a service
                    </a>
                    to get started.
                </div>

            <?php else : ?>

                <div class="fieldflow-bookings-list">

                    <?php foreach ($bookings as $booking) : ?>

                        <?php
                        $status = sanitize_html_class($booking->status);

                        $status_label = ucwords(
                            str_replace('_', ' ', $booking->status)
                        );

                        $details_url = add_query_arg(
                            'ff_booking_id',
                            (int) $booking->id
                        );
                        ?>

                        <article class="fieldflow-booking-card">

                            <div class="fieldflow-booking-card-header">

                                <div>
                                    <span class="fieldflow-booking-reference">
                                        <?php echo esc_html($booking->booking_number); ?>
                                    </span>

                                    <h3>
                                        <?php echo esc_html($booking->service_name); ?>
                                    </h3>
                                </div>

                                <span class="fieldflow-booking-status status-<?php echo esc_attr($status); ?>">
                                    <?php echo esc_html($status_label); ?>
                                </span>

                            </div>

                            <div class="fieldflow-booking-card-details">

                                <div>
                                    <span>Price</span>
                                    <strong>
                                        <?php
                                        echo esc_html(
                                            $booking->currency_code . ' ' .
                                            number_format(
                                                (float) $booking->service_price,
                                                2
                                            )
                                        );
                                        ?>
                                    </strong>
                                </div>

                                <div>
                                    <span>Requested Date</span>
                                    <strong>
                                        <?php
                                        echo esc_html(
                                            mysql2date(
                                                get_option('date_format'),
                                                $booking->requested_date
                                            )
                                        );
                                        ?>
                                    </strong>
                                </div>

                                <div>
                                    <span>Requested Time</span>
                                    <strong>
                                        <?php
                                        echo esc_html(
                                            $booking->requested_time
                                                ? substr($booking->requested_time, 0, 5)
                                                : 'Not specified'
                                        );
                                        ?>
                                    </strong>
                                </div>

                            </div>

                            <div class="fieldflow-booking-card-footer">
                                <a href="<?php echo esc_url($details_url); ?>">
                                    View Details &rarr;
                                </a>
                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

                <?php if ($total_pages > 1) : ?>

                    <nav class="fieldflow-bookings-pagination"
                        aria-label="Booking history pages">

                        <?php if ($page > 1) : ?>
                            <a href="<?php echo esc_url(
                                add_query_arg('ff_bookings_page', $page - 1)
                            ); ?>">
                                &larr; Previous
                            </a>
                        <?php endif; ?>

                        <span>
                            Page <?php echo esc_html($page); ?>
                            of <?php echo esc_html($total_pages); ?>
                        </span>

                        <?php if ($page < $total_pages) : ?>
                            <a href="<?php echo esc_url(
                                add_query_arg('ff_bookings_page', $page + 1)
                            ); ?>">
                                Next &rarr;
                            </a>
                        <?php endif; ?>

                    </nav>

                <?php endif; ?>

            <?php endif; ?>

        </div>

        <?php

        return ob_get_clean();
    }

    /**
     * Render the logged-out booking access page.
     */
    private function renderGuestAccess(bool $show_account_actions = true): string
    {
        $login_url = wp_login_url(get_permalink());
        $register_url = wp_registration_url();

        $lookup_message = '';

        $guest_token = isset($_GET['ff_guest_result'])
            ? sanitize_text_field(wp_unslash($_GET['ff_guest_result']))
            : '';

        if ($guest_token !== '' && strlen($guest_token) === 40) {
            $transient_key = 'fieldflow_guest_lookup_result_' .
                hash('sha256', $guest_token);

            $guest_booking = get_transient($transient_key);

            if ($guest_booking) {
                delete_transient($transient_key);

                return $this->renderGuestBookingResult($guest_booking);
            }
        }

        if (
            isset($_GET['ff_guest_lookup']) &&
            sanitize_key(wp_unslash($_GET['ff_guest_lookup'])) === 'invalid'
        ) {
            $lookup_message = '
                <div class="fieldflow-empty" role="alert">
                    We could not find a booking matching those details.
                    Please check your booking ID and phone number and try again.
                </div>
            ';
        }

        ob_start();
        ?>

        <div class="fieldflow-customer-bookings">

            <div class="fieldflow-bookings-header">
                <div>
                    <h2>Your Bookings, All in One Place</h2>
                    <p>
                        <?php if ($show_account_actions) : ?>
                            Log in to manage your service bookings, track progress,
                            view appointment details, and stay updated.
                        <?php else : ?>
                            Your account isn't linked to a customer profile yet.
                            You can still track an existing booking using your booking details.
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <?php if ($show_account_actions) : ?>
                <div class="fieldflow-bookings-toolbar">
                    <a
                        class="fieldflow-book-another"
                        href="<?php echo esc_url($login_url); ?>"
                    >
                        Log In to Your Account
                    </a>

                    <?php if (get_option('users_can_register')) : ?>
                        <span>
                            Don't have an account?
                            <a href="<?php echo esc_url($register_url); ?>">
                                Create one
                            </a>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <section class="fieldflow-booking-detail-section">
                <h3>Track a Booking as a Guest</h3>

                <p>
                    Enter your booking ID and the phone number you used
                    when making the booking.
                </p>

                <?php echo wp_kses_post($lookup_message); ?>

                <form
                    method="post"
                    action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                    class="fieldflow-guest-lookup-form"
                >
                    <input
                        type="hidden"
                        name="action"
                        value="fieldflow_guest_booking_lookup"
                    >

                    <input
                        type="hidden"
                        name="redirect_to"
                        value="<?php echo esc_url(get_permalink()); ?>"
                    >

                    <?php
                    wp_nonce_field(
                        'fieldflow_guest_booking_lookup',
                        'fieldflow_guest_booking_nonce'
                    );
                    ?>

                    <p>
                        <label for="fieldflow-guest-booking-number">
                            Booking ID
                        </label>

                        <input
                            type="text"
                            id="fieldflow-guest-booking-number"
                            name="booking_number"
                            required
                            maxlength="50"
                        >
                    </p>

                    <p>
                        <label for="fieldflow-guest-booking-phone">
                            Phone Number
                        </label>

                        <input
                            type="tel"
                            id="fieldflow-guest-booking-phone"
                            name="phone"
                            required
                            maxlength="30"
                        >
                    </p>

                    <button type="submit">
                        Find My Booking
                    </button>
                </form>
            </section>

        </div>

        <?php

        return ob_get_clean();
    }

    /**
     * Render limited information for a verified guest booking.
     */
    private function renderGuestBookingResult(object $booking): string
    {
        $status = sanitize_html_class($booking->status);

        $status_label = ucwords(
            str_replace('_', ' ', $booking->status)
        );

        ob_start();
        ?>

        <div class="fieldflow-customer-bookings">

            <div class="fieldflow-booking-detail-header">
                <div>
                    <h2>Booking Details</h2>

                    <p>
                        Booking ID:
                        <strong>
                            <?php echo esc_html($booking->booking_number); ?>
                        </strong>
                    </p>
                </div>

                <span class="fieldflow-booking-status status-<?php echo esc_attr($status); ?>">
                    <?php echo esc_html($status_label); ?>
                </span>
            </div>

            <section class="fieldflow-booking-detail-section">
                <h3>Service Information</h3>

                <div class="fieldflow-booking-detail-grid">
                    <div>
                        <span>Service</span>
                        <strong>
                            <?php echo esc_html($booking->service_name); ?>
                        </strong>
                    </div>

                    <div>
                        <span>Requested Date</span>
                        <strong>
                            <?php
                            echo esc_html(
                                mysql2date(
                                    get_option('date_format'),
                                    $booking->requested_date
                                )
                            );
                            ?>
                        </strong>
                    </div>

                    <div>
                        <span>Requested Time</span>
                        <strong>
                            <?php
                            echo esc_html(
                                $booking->requested_time
                                    ? substr($booking->requested_time, 0, 5)
                                    : 'Not specified'
                            );
                            ?>
                        </strong>
                    </div>
                </div>
            </section>

            <p>
                <a href="<?php echo esc_url(remove_query_arg('ff_guest_result')); ?>">
                    &larr; Back to booking lookup
                </a>
            </p>

        </div>

        <?php

        return ob_get_clean();
    }

    /**
     * Render details for a booking belonging to the current customer.
     */
    private function renderBookingDetails(
        object $booking,
        string $status_filter
    ): string {
        $status = sanitize_html_class($booking->status);

        $status_label = ucwords(
            str_replace('_', ' ', $booking->status)
        );

        $address_parts = array_filter([
            $booking->address_line_1 ?? '',
            $booking->address_line_2 ?? '',
            $booking->city ?? '',
            $booking->state ?? '',
            $booking->postal_code ?? '',
            $booking->country_code ?? '',
        ]);

        $back_url = remove_query_arg('ff_booking_id');

        if ($status_filter !== '') {
            $back_url = add_query_arg(
                'ff_booking_status',
                $status_filter,
                $back_url
            );
        }

        ob_start();
        ?>

        <div class="fieldflow-customer-bookings">

            <div class="fieldflow-booking-detail-header">
                <div>
                    <a
                        class="fieldflow-booking-back"
                        href="<?php echo esc_url($back_url); ?>"
                    >
                        &larr; Back to My Bookings
                    </a>

                    <h2>Booking Details</h2>

                    <p>
                        Reference:
                        <strong>
                            <?php echo esc_html($booking->booking_number); ?>
                        </strong>
                    </p>
                </div>

                <span class="fieldflow-booking-status status-<?php echo esc_attr($status); ?>">
                    <?php echo esc_html($status_label); ?>
                </span>
            </div>

            <section class="fieldflow-booking-detail-section">
                <h3>Service Information</h3>

                <div class="fieldflow-booking-detail-grid">
                    <div>
                        <span>Service</span>
                        <strong><?php echo esc_html($booking->service_name); ?></strong>
                    </div>

                    <div>
                        <span>Price</span>
                        <strong>
                            <?php
                            echo esc_html(
                                $booking->currency_code . ' ' .
                                number_format(
                                    (float) $booking->service_price,
                                    2
                                )
                            );
                            ?>
                        </strong>
                    </div>

                    <div>
                        <span>Estimated Duration</span>
                        <strong>
                            <?php
                            echo esc_html(
                                !empty($booking->estimated_duration)
                                    ? $booking->estimated_duration . ' minutes'
                                    : 'Not specified'
                            );
                            ?>
                        </strong>
                    </div>
                </div>
            </section>

            <section class="fieldflow-booking-detail-section">
                <h3>Requested Schedule</h3>

                <div class="fieldflow-booking-detail-grid">
                    <div>
                        <span>Date</span>
                        <strong>
                            <?php
                            echo esc_html(
                                mysql2date(
                                    get_option('date_format'),
                                    $booking->requested_date
                                )
                            );
                            ?>
                        </strong>
                    </div>

                    <div>
                        <span>Time</span>
                        <strong>
                            <?php
                            echo esc_html(
                                $booking->requested_time
                                    ? substr($booking->requested_time, 0, 5)
                                    : 'Not specified'
                            );
                            ?>
                        </strong>
                    </div>
                </div>
            </section>

            <section class="fieldflow-booking-detail-section">
                <h3>Service Address</h3>

                <p>
                    <?php echo esc_html(implode(', ', $address_parts)); ?>
                </p>
            </section>

            <?php if (!empty($booking->customer_notes)) : ?>
                <section class="fieldflow-booking-detail-section">
                    <h3>Your Notes</h3>
                    <p><?php echo nl2br(esc_html($booking->customer_notes)); ?></p>
                </section>
            <?php endif; ?>

        </div>

        <?php

        return ob_get_clean();
    }

}
