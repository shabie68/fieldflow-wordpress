<?php

namespace FieldFlow\Frontend;

use FieldFlow\Repositories\ServiceRepository;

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

        if (empty($services)) {
            return '<p class="fieldflow-empty">No services are currently available.</p>';
        }

        ob_start();
        ?>
        <div class="fieldflow-services">
            <?php foreach ($services as $service) : ?>
                <article class="fieldflow-service">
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
