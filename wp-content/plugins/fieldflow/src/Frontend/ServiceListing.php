<?php

namespace FieldFlow\Frontend;

use FieldFlow\Repositories\ServiceRepository;
use FieldFlow\Services\SettingsService;

defined('ABSPATH') || exit;

final class ServiceListing
{
    public function register(): void
    {
        add_shortcode('fieldflow_services', [$this, 'render']);
        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);
    }

    public function render(): string
    {
        $repository = new ServiceRepository();
        $services = $repository->getActiveServices();
        $currency_code = SettingsService::get('currency_code') ?: 'PKR';

        if (empty($services)) {
            return '<p class="fieldflow-empty">No services are currently available.</p>';
        }

        $is_booking_page = is_page('book-a-service');

        ob_start();
        ?>
        <?php if ($is_booking_page) : ?>
            <div class="ff-booking-intro">
                <h1>Find the Right Service for Your Home</h1>
                <p>Professional home maintenance and repair services, booked in just a few steps.</p>
            </div>
        <?php endif; ?>

        <div class="fieldflow-services <?php echo $is_booking_page ? 'ff-booking-service-selector' : ''; ?>">
            <?php foreach ($services as $service) : ?>

                <article
                    class="fieldflow-service <?php echo $is_booking_page ? 'ff-selectable-service' : ''; ?>"
                    data-service-id="<?php echo esc_attr($service->id); ?>"
                    data-service-name="<?php echo esc_attr($service->name); ?>"
                    data-service-price="<?php echo esc_attr(number_format((float) $service->base_price, 2, '.', '')); ?>"
                    data-service-duration="<?php echo esc_attr((int) $service->estimated_duration); ?>"
                    <?php if ($is_booking_page) : ?>
                        role="button"
                        tabindex="0"
                        aria-pressed="false"
                    <?php endif; ?>
                >
                    <h3><?php echo esc_html($service->name); ?></h3>

                    <?php if (!empty($service->category)) : ?>
                        <p class="fieldflow-service-category">
                            <?php echo esc_html($service->category); ?>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($service->description)) : ?>
                        <p><?php echo esc_html($service->description); ?></p>
                    <?php endif; ?>

                    <p class="fieldflow-service-price">
                        <?php echo esc_html($currency_code); ?>
                            <?php echo esc_html(number_format((float) $service->base_price, 2)); ?>
                    </p>

                    <?php if (!empty($service->estimated_duration)) : ?>
                        <p>
                            Duration: <?php echo esc_html($service->estimated_duration); ?> minutes
                        </p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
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

        if (!$post || !has_shortcode($post->post_content, 'fieldflow_services')) {
            return;
        }

        wp_enqueue_style(
            'fieldflow-frontend',
            plugins_url('../../assets/css/frontend.css', __FILE__),
            [],
            '1.0.0'
        );
    }
}
