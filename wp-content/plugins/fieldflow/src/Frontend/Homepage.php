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
        $services = array_slice($repository->getActiveServices(), 0, 5);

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

                                <?php
                                $service_icons = [
                                    'AC Repair' => '❄',
                                    'Solar Installation' => '☀',
                                    'Electrical Repair' => '⚡',
                                    'Plumbing Services' => '💧',
                                    'Home Appliance Repair' => '⚙',
                                ];

                                $service_icon = $service_icons[$service->name] ?? '🔧';
                                ?>

                                <div class="fieldflow-home-service-icon" aria-hidden="true">
                                    <?php echo esc_html($service_icon); ?>
                                </div>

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
                                            <?php echo esc_html($service->estimated_duration); ?>
                                            minutes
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

            <section class="fieldflow-why-choose">

                <div class="fieldflow-section-heading">
                    <span class="fieldflow-eyebrow">THE FIELDFLOW ADVANTAGE</span>
                    <h2>Why Choose FieldFlow?</h2>
                    <p>
                        A simpler way to request, schedule, and manage
                        your service appointments.
                    </p>
                </div>

                <div class="fieldflow-why-grid">

                    <article class="fieldflow-why-card">
                        <div class="fieldflow-why-icon">📅</div>
                        <h3>Easy Online Booking</h3>
                        <p>
                            Browse available services and submit
                            your request through a simple online form.
                        </p>
                    </article>

                    <article class="fieldflow-why-card">
                        <div class="fieldflow-why-icon">🕒</div>
                        <h3>Flexible Scheduling</h3>
                        <p>
                            Choose a preferred date and time
                            when submitting your service request.
                        </p>
                    </article>

                    <article class="fieldflow-why-card">
                        <div class="fieldflow-why-icon">💳</div>
                        <h3>Transparent Pricing</h3>
                        <p>
                            View the listed base price and estimated
                            duration before booking a service.
                        </p>
                    </article>

                    <article class="fieldflow-why-card">
                        <div class="fieldflow-why-icon">📍</div>
                        <h3>Booking Status Tracking</h3>
                        <p>
                            Check your booking progress through
                            your customer account.
                        </p>
                    </article>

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
                        <div class="fieldflow-step-top">
                            <span>01</span>
                            <div class="fieldflow-step-icon">⌕</div>
                        </div>
                        <h3>Choose Your Service</h3>
                        <p>
                            Explore our available services and select
                            the solution that best matches your needs.
                        </p>
                    </article>

                    <article>
                        <div class="fieldflow-step-top">
                            <span>02</span>
                            <div class="fieldflow-step-icon">▦</div>
                        </div>
                        <h3>Schedule Your Booking</h3>
                        <p>
                            Enter your details, select a convenient date
                            and time, and submit your service request.
                        </p>
                    </article>

                    <article>
                        <div class="fieldflow-step-top">
                            <span>03</span>
                            <div class="fieldflow-step-icon">✓</div>
                        </div>
                        <h3>Track Your Booking</h3>
                        <p>
                            Visit your account to follow your booking
                            status and stay informed about its progress.
                        </p>
                    </article>

                </div>

            </section>

            <section class="fieldflow-testimonials">

                <div class="fieldflow-section-heading">
                    <span class="fieldflow-eyebrow">CUSTOMER EXPERIENCE</span>
                    <h2>What a Great Service Experience Looks Like</h2>
                    <p>
                        A simple, convenient way to request and manage
                        the services you need.
                    </p>
                </div>

                <div class="fieldflow-testimonial-grid">

                    <article class="fieldflow-testimonial-card">
                        <div class="fieldflow-testimonial-stars">★★★★★</div>
                        <p>
                            "Finding the right service and submitting
                            a booking should be simple and convenient.
                            FieldFlow makes that process straightforward."
                        </p>
                        <div class="fieldflow-testimonial-author">
                            <div class="fieldflow-testimonial-avatar">B</div>
                            <div>
                                <h3>Booking Experience</h3>
                                <span>Illustrative example</span>
                            </div>
                        </div>
                    </article>

                    <article class="fieldflow-testimonial-card">
                        <div class="fieldflow-testimonial-stars">★★★★★</div>
                        <p>
                            "Being able to choose a preferred date and
                            time makes arranging a service much easier.
                            A clear booking process saves effort."
                        </p>
                        <div class="fieldflow-testimonial-author">
                            <div class="fieldflow-testimonial-avatar">S</div>
                            <div>
                                <h3>Scheduling Experience</h3>
                                <span>Illustrative example</span>
                            </div>
                        </div>
                    </article>

                    <article class="fieldflow-testimonial-card">
                        <div class="fieldflow-testimonial-stars">★★★★★</div>
                        <p>
                            "Having a place to check booking progress
                            makes it easier to stay informed about
                            a service request."
                        </p>
                        <div class="fieldflow-testimonial-author">
                            <div class="fieldflow-testimonial-avatar">T</div>
                            <div>
                                <h3>Booking Tracking</h3>
                                <span>Illustrative example</span>
                            </div>
                        </div>
                    </article>

                </div>

                <p class="fieldflow-testimonial-disclaimer">
                    These are illustrative examples, not actual customer reviews.
                </p>

            </section>

            <section class="fieldflow-questions-banner">
                <div>
                    <span class="fieldflow-eyebrow">NEED MORE INFORMATION?</span>
                    <h2>Have Questions?</h2>
                    <p>
                        Find answers to common questions about our services
                        and bookings, or get in touch with our team.
                    </p>
                </div>

                <div class="fieldflow-questions-actions">
                    <a href="<?php echo esc_url(home_url('/faqs/')); ?>"
                       class="fieldflow-button">
                        Visit FAQs
                    </a>

                    <a href="<?php echo esc_url(home_url('/contact-us/')); ?>"
                       class="fieldflow-questions-contact">
                        Contact Us →
                    </a>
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
            '1.2.0'
        );

        wp_enqueue_script(
            'fieldflow-homepage',
            plugins_url('../../assets/js/homepage.js', __FILE__),
            [],
            '1.0.0',
            true
        );
    }
}
