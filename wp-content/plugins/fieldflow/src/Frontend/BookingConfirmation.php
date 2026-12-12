<?php

namespace FieldFlow\Frontend;

use FieldFlow\Repositories\BookingRepository;

defined('ABSPATH') || exit;

final class BookingConfirmation
{
    public function register(): void
    {
        add_shortcode(
            'fieldflow_booking_confirmation',
            [$this, 'render']
        );

        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);
    }

    public static function createToken(int $booking_id): string
    {
        $token = bin2hex(random_bytes(32));

        set_transient(
            'fieldflow_confirmation_' . hash('sha256', $token),
            $booking_id,
            DAY_IN_SECONDS
        );

        return $token;
    }

    public function render(): string
    {
        $token = sanitize_text_field(
            wp_unslash($_GET['token'] ?? '')
        );

        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return '<div class="fieldflow-confirmation-error">Invalid or expired confirmation link.</div>';
        }

        $booking_id = get_transient(
            'fieldflow_confirmation_' . hash('sha256', $token)
        );

        if (!$booking_id) {
            return '<div class="fieldflow-confirmation-error">This confirmation link has expired or is invalid.</div>';
        }

        $booking = (new BookingRepository())->find((int) $booking_id);

        if (!$booking) {
            return '<div class="fieldflow-confirmation-error">Booking details could not be found.</div>';
        }

        ob_start();
        ?>
        <div class="fieldflow-confirmation">
            <div class="fieldflow-confirmation-icon">✓</div>

            <h2>Booking Request Received!</h2>

            <p class="fieldflow-confirmation-message">
                Thank you for choosing FieldFlow. Your service request
                has been successfully submitted.
            </p>

            <div class="fieldflow-confirmation-reference">
                <span>Booking Reference</span>
                <strong><?php echo esc_html($booking->booking_number); ?></strong>
            </div>

            <div class="fieldflow-confirmation-details">
                <h3>Booking Details</h3>

                <p>
                    <span>Service</span>
                    <strong><?php echo esc_html($booking->service_name); ?></strong>
                </p>

                <p>
                    <span>Price</span>
                    <strong>
                        <?php
                        echo esc_html(
                            $booking->currency_code . ' ' .
                            number_format((float) $booking->service_price, 2)
                        );
                        ?>
                    </strong>
                </p>

                <p>
                    <span>Requested Date</span>
                    <strong><?php echo esc_html($booking->requested_date); ?></strong>
                </p>

                <p>
                    <span>Requested Time</span>
                    <strong><?php echo esc_html($booking->requested_time ?: 'Not specified'); ?></strong>
                </p>

                <p>
                    <span>Status</span>
                    <strong><?php echo esc_html(ucfirst(str_replace('_', ' ', $booking->status))); ?></strong>
                </p>
            </div>

            <p class="fieldflow-confirmation-note">
                Our team will review your request and contact you
                with further details.
            </p>

            <a href="<?php echo esc_url(home_url('/')); ?>">
                Return to Home
            </a>
        </div>
        <?php

        return (string) ob_get_clean();
    }

    public function enqueueAssets(): void
    {
        if (!is_singular()) {
            return;
        }

        global $post;

        if (
            !$post instanceof \WP_Post ||
            !has_shortcode(
                $post->post_content,
                'fieldflow_booking_confirmation'
            )
        ) {
            return;
        }

        wp_enqueue_style(
            'fieldflow-confirmation',
            plugins_url('../../assets/css/frontend.css', __FILE__),
            [],
            '1.0.0'
        );
    }
}
