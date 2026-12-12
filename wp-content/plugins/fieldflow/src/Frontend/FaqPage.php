<?php

namespace FieldFlow\Frontend;

defined('ABSPATH') || exit;

final class FaqPage
{
    public function register(): void
    {
        add_shortcode('fieldflow_faq_page', [$this, 'render']);
    }

    public function render(): string
    {
        $booking_url = home_url('/book-a-service/');
        $history_url = home_url('/my-bookings/');
        $contact_url = home_url('/contact-us/');

        $faqs = [
            [
                'category' => 'Booking',
                'question' => 'How do I book a service?',
                'answer' => 'Browse our available services, select the service you need, provide your contact and location details, and choose your preferred appointment date and time. Submit the form to create your booking request.',
            ],
            [
                'category' => 'Booking',
                'question' => 'Do I need an account to book a service?',
                'answer' => 'You can submit a booking request using the booking form. Creating or using an account also allows you to access your booking history through the My Bookings page.',
            ],
            [
                'category' => 'Booking',
                'question' => 'Can I choose my preferred appointment time?',
                'answer' => 'Yes. The booking form lets you provide a requested date and time. Your request is subject to review and confirmation by the service team.',
            ],
            [
                'category' => 'Bookings',
                'question' => 'How can I check my booking status?',
                'answer' => 'Sign in to your customer account and visit My Bookings to see your bookings and their current statuses.',
            ],
            [
                'category' => 'Bookings',
                'question' => 'What do the different booking statuses mean?',
                'answer' => 'Pending means your request is awaiting review. Confirmed means it has been accepted. Assigned means a technician has been assigned. In Progress means the job has started. Completed means the service job has been marked complete. Cancelled means the booking has been cancelled.',
            ],
            [
                'category' => 'Bookings',
                'question' => 'Can I cancel or change my booking?',
                'answer' => 'Please contact the service team to request a change or cancellation. Requests are subject to the booking status and the service team’s review.',
            ],
            [
                'category' => 'Pricing',
                'question' => 'Where can I see service prices?',
                'answer' => 'Available service prices are displayed on the Services page. The displayed price is the listed base price for that service.',
            ],
            [
                'category' => 'Technicians',
                'question' => 'Will I know which technician is assigned?',
                'answer' => 'Technician assignments are managed by the service team. Contact the team if you need further information about your appointment.',
            ],
            [
                'category' => 'Account',
                'question' => 'Where can I find my previous bookings?',
                'answer' => 'Sign in using the customer account associated with your bookings and open the My Bookings page. Your booking history is linked to your account.',
            ],
            [
                'category' => 'Support',
                'question' => 'What should I do if I need help?',
                'answer' => 'Visit our Contact Us page and send your question to the service team. Include your booking reference if your question concerns an existing booking.',
            ],
        ];

        ob_start();
        ?>

        <main class="ff-faq-page">

            <section class="ff-faq-hero">
                <span class="fieldflow-eyebrow">HELP & SUPPORT</span>

                <h1>Frequently Asked Questions</h1>

                <p>
                    Find answers to common questions about services,
                    bookings, accounts, and how FieldFlow works.
                </p>

                <a href="<?php echo esc_url($booking_url); ?>"
                   class="fieldflow-button">
                    Book a Service
                </a>
            </section>

            <section class="ff-faq-content">

                <div class="ff-faq-heading">
                    <span class="fieldflow-eyebrow">HOW CAN WE HELP?</span>
                    <h2>Answers to Your Questions</h2>
                    <p>
                        Browse the questions below to learn more
                        about using FieldFlow.
                    </p>
                </div>

                <div class="ff-faq-list">

                    <?php foreach ($faqs as $index => $faq) : ?>

                        <details class="ff-faq-item"
                            <?php echo $index === 0 ? 'open' : ''; ?>>

                            <summary>
                                <span class="ff-faq-question">
                                    <?php echo esc_html($faq['question']); ?>
                                </span>

                                <span class="ff-faq-toggle"
                                      aria-hidden="true"></span>
                            </summary>

                            <div class="ff-faq-answer">
                                <p>
                                    <?php echo esc_html($faq['answer']); ?>
                                </p>
                            </div>

                        </details>

                    <?php endforeach; ?>

                </div>

                <div class="ff-faq-shortcuts">

                    <a href="<?php echo esc_url($history_url); ?>">
                        View My Bookings →
                    </a>

                    <a href="<?php echo esc_url($contact_url); ?>">
                        Contact Support →
                    </a>

                </div>

            </section>

            <section class="ff-faq-cta">
                <h2>Still Have Questions?</h2>

                <p>
                    Our contact page is the place to send your
                    questions and booking enquiries.
                </p>

                <a href="<?php echo esc_url($contact_url); ?>"
                   class="fieldflow-button fieldflow-button-light">
                    Contact Us
                </a>
            </section>

        </main>

        <?php

        return (string) ob_get_clean();
    }
}