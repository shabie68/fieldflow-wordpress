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

        $user_id = get_current_user_id();

        $customer = (new CustomerRepository())->findByUserId($user_id);

        if (!$customer) {
            return '<div class="fieldflow-empty">No customer profile is linked to your account. Please contact our team for assistance.</div>';
        }

        $customer_id = (int) $customer->id;

        $page = max(
            1,
            absint($_GET['ff_bookings_page'] ?? 1)
        );

        $bookings_repository = new BookingRepository();

        $total = $bookings_repository->countByCustomerId($customer_id);

        $total_pages = (int) ceil($total / self::PER_PAGE);

        if ($total_pages > 0) {
            $page = min($page, $total_pages);
        }

        $bookings = $bookings_repository->paginateByCustomerId(
            $customer_id,
            $page,
            self::PER_PAGE
        );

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

            <?php if (empty($bookings)) : ?>

                <div class="fieldflow-empty">
                    You haven't made any bookings yet.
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
}
