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

    
    public function render(): string
    {
        if (!is_user_logged_in()) {
            return sprintf(
                '<div class="fieldflow-empty">Please <a href="%s">log in</a> to view your bookings.</div>',
                esc_url(wp_login_url(get_permalink()))
            );
        }

        $customer = (new CustomerRepository())->findByUserId(
            get_current_user_id()
        );

        if (!$customer) {
            return '<div class="fieldflow-empty">No customer profile is linked to your account. Please contact our team for assistance.</div>';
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
