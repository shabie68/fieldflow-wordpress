<?php

namespace FieldFlow\Frontend;

defined('ABSPATH') || exit;

final class AboutPage
{
    public function register(): void
    {
        add_shortcode('fieldflow_about_page', [$this, 'render']);
    }

    public function render(): string
    {
        $booking_url = home_url('/book-a-service/');
        $services_url = home_url('/services/');

        ob_start();
        ?>

        <main class="ff-about-page">

            <section class="ff-about-hero">
                <span class="fieldflow-eyebrow">ABOUT FIELDFLOW</span>

                <h1>Making Service Management Simpler.</h1>

                <p>
                    We believe finding, booking, and managing professional
                    services should be straightforward. FieldFlow brings
                    the service journey together in one convenient place.
                </p>

                <a href="<?php echo esc_url($services_url); ?>"
                   class="fieldflow-button">
                    Explore Our Services
                </a>
            </section>

            <section class="ff-about-intro">

                <div class="ff-about-intro-content">
                    <span class="fieldflow-eyebrow">WHO WE ARE</span>

                    <h2>A Simpler Way to Connect with Services</h2>

                    <p>
                        FieldFlow is a field service management platform
                        designed to make service requests easier to
                        organize and follow.
                    </p>

                    <p>
                        Customers can explore available services, submit
                        booking requests, provide service location details,
                        and track their bookings through their account.
                    </p>

                    <p>
                        Behind the scenes, service teams can manage
                        bookings, coordinate technicians, and follow
                        each job through its lifecycle.
                    </p>
                </div>

                <div class="ff-about-highlight">
                    <span class="ff-about-highlight-icon">✓</span>
                    <h3>From Request to Completion</h3>
                    <p>
                        A connected workflow that helps bring customers,
                        bookings, and field operations together.
                    </p>

                    <div class="ff-about-highlight-points">
                        <span>✓ Easy service discovery</span>
                        <span>✓ Convenient booking requests</span>
                        <span>✓ Booking progress visibility</span>
                        <span>✓ Organized service operations</span>
                    </div>
                </div>

            </section>

            <section class="ff-about-mission">

                <div>
                    <span class="fieldflow-eyebrow">OUR MISSION</span>
                    <h2>Make Every Service Interaction Easier.</h2>
                    <p>
                        Our goal is to simplify the way people request
                        services and the way teams coordinate the work
                        needed to deliver them.
                    </p>
                </div>

            </section>

            <section class="ff-about-values">

                <div class="ff-about-section-heading">
                    <span class="fieldflow-eyebrow">WHAT MATTERS TO US</span>
                    <h2>Our Core Principles</h2>
                    <p>
                        The principles behind the FieldFlow experience.
                    </p>
                </div>

                <div class="ff-about-value-grid">

                    <article>
                        <span class="ff-about-value-icon">01</span>
                        <h3>Simplicity</h3>
                        <p>
                            Make discovering and requesting services
                            straightforward and convenient.
                        </p>
                    </article>

                    <article>
                        <span class="ff-about-value-icon">02</span>
                        <h3>Transparency</h3>
                        <p>
                            Keep booking details and service progress
                            easy to understand.
                        </p>
                    </article>

                    <article>
                        <span class="ff-about-value-icon">03</span>
                        <h3>Organization</h3>
                        <p>
                            Bring customers, bookings, and technicians
                            into a coordinated workflow.
                        </p>
                    </article>

                    <article>
                        <span class="ff-about-value-icon">04</span>
                        <h3>Continuous Improvement</h3>
                        <p>
                            Build a better service experience through
                            thoughtful tools and improvements.
                        </p>
                    </article>

                </div>

            </section>

            <section class="ff-about-process">

                <div class="ff-about-section-heading">
                    <span class="fieldflow-eyebrow">THE PROCESS</span>
                    <h2>How FieldFlow Works</h2>
                </div>

                <div class="ff-about-process-grid">

                    <article>
                        <span>01</span>
                        <h3>Discover</h3>
                        <p>
                            Explore available services and choose
                            what you need.
                        </p>
                    </article>

                    <article>
                        <span>02</span>
                        <h3>Request</h3>
                        <p>
                            Submit your details and preferred
                            appointment time.
                        </p>
                    </article>

                    <article>
                        <span>03</span>
                        <h3>Coordinate</h3>
                        <p>
                            The service team reviews and manages
                            the booking.
                        </p>
                    </article>

                    <article>
                        <span>04</span>
                        <h3>Track</h3>
                        <p>
                            Follow your booking through your
                            customer account.
                        </p>
                    </article>

                </div>

            </section>

            <section class="ff-about-cta">
                <h2>Let's Get Your Service Started.</h2>
                <p>
                    Explore available services and submit your
                    booking request in just a few steps.
                </p>

                <a href="<?php echo esc_url($booking_url); ?>"
                   class="fieldflow-button fieldflow-button-light">
                    Book a Service
                </a>
            </section>

        </main>

        <?php

        return (string) ob_get_clean();
    }
}
