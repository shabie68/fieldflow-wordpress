<?php

namespace FieldFlow\Frontend;

use FieldFlow\Repositories\ServiceRepository;

defined('ABSPATH') || exit;

final class Homepage
{
    public function register(): void
    {
        add_shortcode('fieldflow_homepage', [$this, 'render']);
        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);
    }

    public function render(): string
    {
        $repository = new ServiceRepository();
        $services = array_slice($repository->getActiveServices(), 0, 3);

        $booking_url = home_url('/book-a-service/');

        ob_start();
        ?>

        <div class="fieldflow-homepage">

            <section class="fieldflow-hero">
                <div class="fieldflow-hero-content">
                    <span class="fieldflow-eyebrow">
                        PROFESSIONAL FIELD SERVICES
                    </span>

                    <h1>
                        Reliable Services.
                        <span>Right When You Need Them.</span>
                    </h1>

                    <p>
                        Book trusted professional services with ease.
                        Choose your service, select a convenient time,
                        and let our team take care of the rest.
                    </p>

                    <div class="fieldflow-hero-actions">
                        <a href="<?php echo esc_url($booking_url); ?>"
                           class="fieldflow-button">
                            Book a Service
                        </a>

                        <a href="#fieldflow-services"
                           class="fieldflow-button-secondary">
                            Explore Services
                        </a>
                    </div>

                    <div class="fieldflow-hero-note">
                        Simple booking · Professional service · Easy tracking
                    </div>
                </div>

                <div class="fieldflow-hero-visual">
                    <div class="fieldflow-hero-card">
                        <span class="fieldflow-hero-icon">✓</span>
                        <h3>Service Made Simple</h3>
                        <p>
                            Manage your service requests from booking
                            to completion.
                        </p>
                    </div>
                </div>
            </section>

            <section class="fieldflow-home-services"
                     id="fieldflow-services">

                <div class="fieldflow-section-heading">
                    <span class="fieldflow-eyebrow">WHAT WE OFFER</span>
                    <h2>Explore Our Services</h2>
                    <p>
                        Discover our available services and find
                        the right solution for your needs.
                    </p>
                </div>

                <?php if (!empty($services)) : ?>

                    <div class="fieldflow-home-service-grid">

                        <?php foreach ($services as $service) : ?>

                            <article class="fieldflow-home-service-card">

                                <?php if (!empty($service->category)) : ?>
                                    <span class="fieldflow-home-service-category">
                                        <?php echo esc_html($service->category); ?>
                                    </span>
                                <?php endif; ?>

                                <h3>
                                    <?php echo esc_html($service->name); ?>
                                </h3>

                                <p>
                                    <?php
                                    echo esc_html(
                                        $service->description ?: 'Professional service tailored to your requirements.'
                                    );
                                    ?>
                                </p>

                                <div class="fieldflow-home-service-meta">
                                    <strong>
                                        <?php
                                        echo esc_html(
                                            number_format((float) $service->base_price, 2)
                                        );
                                        ?>
                                    </strong>

                                    <?php if (!empty($service->estimated_duration)) : ?>
                                        <span>
                                            <?php
                                            echo esc_html($service->estimated_duration);
                                            ?> minutes
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <a href="<?php echo esc_url($booking_url); ?>">
                                    Book this service →
                                </a>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else : ?>

                    <p class="fieldflow-empty">
                        Our services will be available soon.
                    </p>

                <?php endif; ?>

                <div class="fieldflow-section-action">
                    <a href="<?php echo esc_url($booking_url); ?>"
                       class="fieldflow-button">
                        View All Services
                    </a>
                </div>

            </section>

            <section class="fieldflow-how-it-works">

                <div class="fieldflow-section-heading">
                    <span class="fieldflow-eyebrow">GETTING STARTED</span>
                    <h2>How It Works</h2>
                    <p>
                        Getting the service you need is simple.
                    </p>
                </div>

                <div class="fieldflow-steps">

                    <article>
                        <span>01</span>
                        <h3>Choose a Service</h3>
                        <p>
                            Browse available services and select
                            the one that meets your needs.
                        </p>
                    </article>

                    <article>
                        <span>02</span>
                        <h3>Book Your Appointment</h3>
                        <p>
                            Provide your details and choose your
                            preferred date and time.
                        </p>
                    </article>

                    <article>
                        <span>03</span>
                        <h3>Track Your Booking</h3>
                        <p>
                            Follow your service request and
                            check its progress through your account.
                        </p>
                    </article>

                </div>

            </section>

            <section class="fieldflow-home-cta">
                <h2>Ready to Get Started?</h2>
                <p>
                    Submit your service request today and let us
                    take care of the rest.
                </p>

                <a href="<?php echo esc_url($booking_url); ?>"
                   class="fieldflow-button fieldflow-button-light">
                    Book Your Service
                </a>
            </section>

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

        if (!$post || !has_shortcode($post->post_content, 'fieldflow_homepage')) {
            return;
        }

        wp_enqueue_style(
            'fieldflow-frontend',
            plugins_url('../../assets/css/frontend.css', __FILE__),
            [],
            '1.1.0'
        );
    }
}
