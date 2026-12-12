<?php

namespace FieldFlow\Frontend;

use FieldFlow\Repositories\ServiceRepository;

defined('ABSPATH') || exit;

final class ServicesPage
{
    public function register(): void
    {
        add_shortcode('fieldflow_services_page', [$this, 'render']);
    }

    public function render(): string
    {
        $repository = new ServiceRepository();
        $services = $repository->getActiveServices();

        $booking_url = home_url('/book-a-service/');

        ob_start();
        ?>

        <main class="ff-services-page">

            <section class="ff-services-hero">
                <span class="fieldflow-eyebrow">OUR SERVICES</span>

                <h1>Professional Services, Made Simple.</h1>

                <p>
                    Explore our available services, find the right
                    solution for your needs, and book your appointment
                    with ease.
                </p>

                <a href="<?php echo esc_url($booking_url); ?>"
                   class="fieldflow-button">
                    Book a Service
                </a>
            </section>

            <section class="ff-services-content">

                <div class="ff-services-heading">
                    <span class="fieldflow-eyebrow">WHAT WE OFFER</span>
                    <h2>Explore Our Services</h2>
                    <p>
                        Choose from our currently available professional
                        services.
                    </p>
                </div>

                <?php if (!empty($services)) : ?>

                    <div class="ff-services-grid">

                        <?php foreach ($services as $service) : ?>

                            <article class="ff-service-card">

                                <div class="ff-service-card-top">
                                    <span class="ff-service-icon">✓</span>

                                    <?php if (!empty($service->category)) : ?>
                                        <span class="ff-service-category">
                                            <?php echo esc_html($service->category); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <h3>
                                    <?php echo esc_html($service->name); ?>
                                </h3>

                                <p class="ff-service-description">
                                    <?php
                                    echo esc_html(
                                        $service->description
                                        ?: 'Professional service tailored to your requirements.'
                                    );
                                    ?>
                                </p>

                                <div class="ff-service-details">

                                    <div>
                                        <span>Starting from</span>
                                        <strong>
                                            <?php
                                            echo esc_html(
                                                number_format(
                                                    (float) $service->base_price,
                                                    2
                                                )
                                            );
                                            ?>
                                        </strong>
                                    </div>

                                    <?php if (!empty($service->estimated_duration)) : ?>
                                        <div class="ff-service-duration">
                                            <span>Estimated duration</span>
                                            <strong>
                                                <?php
                                                echo esc_html(
                                                    $service->estimated_duration
                                                );
                                                ?> minutes
                                            </strong>
                                        </div>
                                    <?php endif; ?>

                                </div>

                                <a class="ff-service-book-link"
                                   href="<?php echo esc_url($booking_url); ?>">
                                    Book This Service
                                    <span aria-hidden="true">→</span>
                                </a>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else : ?>

                    <div class="ff-services-empty">
                        <h3>Services Coming Soon</h3>
                        <p>
                            We're preparing our services for you.
                            Please check back soon.
                        </p>
                    </div>

                <?php endif; ?>

            </section>

            <section class="ff-services-cta">
                <h2>Need a Service?</h2>
                <p>
                    Submit your request and choose a convenient
                    appointment date and time.
                </p>

                <a href="<?php echo esc_url($booking_url); ?>"
                   class="fieldflow-button fieldflow-button-light">
                    Get Started
                </a>
            </section>

        </main>

        <?php

        return (string) ob_get_clean();
    }
}
