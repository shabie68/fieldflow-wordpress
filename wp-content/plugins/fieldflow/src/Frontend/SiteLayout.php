<?php

namespace FieldFlow\Frontend;

defined('ABSPATH') || exit;

final class SiteLayout
{
    public function register(): void
    {
        add_action('wp_body_open', [$this, 'renderHeader'], 1);
        add_action('wp_footer', [$this, 'renderFooter'], 5);
        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);
    }

    public function renderHeader(): void
    {
        if (is_admin()) {
            return;
        }

        $home = home_url('/');
        $services = home_url('/services/');
        $about = home_url('/about-us/');
        $faqs = home_url('/faqs/');
        $contact = home_url('/contact-us/');
        $bookings = home_url('/my-bookings/');
        $booking = home_url('/book-a-service/');
        ?>
        <header class="ff-site-header">
            <div class="ff-header-inner">

                <a class="ff-brand" href="<?php echo esc_url($home); ?>">
                    <span class="ff-brand-icon">F</span>
                    <span>FieldFlow</span>
                </a>

                <button
                    class="ff-mobile-menu-toggle"
                    type="button"
                    aria-expanded="false"
                    aria-controls="ff-mobile-navigation"
                    aria-label="Open navigation menu"
                >
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <nav class="ff-main-nav" aria-label="Main navigation">
                    <a href="<?php echo esc_url($home); ?>">Home</a>
                    <a href="<?php echo esc_url($services); ?>">Services</a>
                    <a href="<?php echo esc_url($about); ?>">About Us</a>
                    <a href="<?php echo esc_url($faqs); ?>">FAQs</a>
                    <a href="<?php echo esc_url($contact); ?>">Contact</a>
                </nav>

                <div class="ff-header-actions">
                    <a class="ff-bookings-link"
                       href="<?php echo esc_url($bookings); ?>">
                        My Bookings
                    </a>

                    <a class="ff-header-cta"
                       href="<?php echo esc_url($booking); ?>">
                        Book a Service
                    </a>
                </div>

            </div>

            <nav
                class="ff-mobile-nav"
                id="ff-mobile-navigation"
                aria-label="Mobile navigation"
                hidden
            >
                <a href="<?php echo esc_url($home); ?>">Home</a>
                <a href="<?php echo esc_url($services); ?>">Services</a>
                <a href="<?php echo esc_url($about); ?>">About Us</a>
                <a href="<?php echo esc_url($faqs); ?>">FAQs</a>
                <a href="<?php echo esc_url($contact); ?>">Contact</a>
                <a href="<?php echo esc_url($bookings); ?>">My Bookings</a>
                <a class="ff-mobile-nav-cta"
                   href="<?php echo esc_url($booking); ?>">
                    Book a Service
                </a>
            </nav>
        </header>
        <?php
    }

    public function renderFooter(): void
    {
        if (is_admin()) {
            return;
        }

        $home = home_url('/');
        ?>
        <footer class="ff-site-footer">
            <div class="ff-footer-inner">

                <div class="ff-footer-main">

                    <div class="ff-footer-brand">
                        <a class="ff-brand ff-footer-logo"
                        href="<?php echo esc_url($home); ?>">
                            <span>FieldFlow</span>
                        </a>

                        <p>
                            Making professional services easier to
                            discover, book and manage.
                        </p>
                    </div>

                    <div class="ff-footer-column">
                        <h3>Explore</h3>
                        <a href="<?php echo esc_url(home_url('/')); ?>">Home</a>
                        <a href="<?php echo esc_url(home_url('/services/')); ?>">Our Services</a>
                        <a href="<?php echo esc_url(home_url('/about-us/')); ?>">About Us</a>
                        <a href="<?php echo esc_url(home_url('/faqs/')); ?>">FAQs</a>
                    </div>

                    <div class="ff-footer-column">
                        <h3>Customer Support</h3>
                        <a href="<?php echo esc_url(home_url('/contact-us/')); ?>">Contact Us</a>
                        <a href="<?php echo esc_url(home_url('/book-a-service/')); ?>">Book a Service</a>
                        <a href="<?php echo esc_url(home_url('/my-bookings/')); ?>">My Bookings</a>
                    </div>

                    <div class="ff-footer-column">
                        <h3>Legal</h3>
                        <a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">
                            Privacy Policy
                        </a>
                        <a href="<?php echo esc_url(home_url('/terms-and-conditions/')); ?>">
                            Terms &amp; Conditions
                        </a>
                    </div>

                </div>

                <div class="ff-footer-bottom">
                    <p>
                        &copy; <?php echo esc_html(wp_date('Y')); ?>
                        FieldFlow. All rights reserved.
                    </p>
                    <span>Professional Services. Simplified.</span>
                </div>

            </div>
        </footer>
        <?php
    }

    public function enqueueAssets(): void
    {
        if (is_admin()) {
            return;
        }

        wp_enqueue_style(
            'fieldflow-frontend',
            plugins_url('../../assets/css/frontend.css', __FILE__),
            [],
            '1.2.2'
        );

        wp_enqueue_script(
            'fieldflow-mobile-navigation',
            plugins_url('../../assets/js/mobile-navigation.js', __FILE__),
            [],
            '1.0.0',
            true
        );
    }
}
