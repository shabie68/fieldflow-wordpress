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
                'answer' => 'Visit the Services page and choose the service you need. Complete the booking form with your contact details, service location, and preferred appointment date and time. Review your information and submit your request.',
            ],
            [
                'category' => 'Booking',
                'question' => 'Do I need an account to book a service?',
                'answer' => 'No. You can submit a booking request without creating an account. However, using a customer account allows you to access your booking history through the My Bookings page.',
            ],
            [
                'category' => 'Booking',
                'question' => 'Can I choose my preferred appointment time?',
                'answer' => 'Yes. You can select your preferred date and time when submitting a booking request. The requested schedule is subject to review and confirmation by the service team.',
            ],
            [
                'category' => 'Bookings',
                'question' => 'How can I check my booking status?',
                'answer' => 'Sign in to your customer account and visit the My Bookings page. You can view your bookings and their latest recorded statuses there.',
            ],
            [
                'category' => 'Bookings',
                'question' => 'What do the different booking statuses mean?',
                'answer' => 'Pending: Your request is awaiting review. Confirmed: Your booking has been accepted. Assigned: A technician has been assigned. In Progress: The service work has started. Completed: The job has been marked complete. Cancelled: The booking has been cancelled.',
            ],
            [
                'category' => 'Bookings',
                'question' => 'Can I cancel or change my booking?',
                'answer' => 'Please contact the service team to request a booking change or cancellation. Your request will be reviewed based on the current booking status.',
            ],
            [
                'category' => 'Pricing',
                'question' => 'Where can I see service prices?',
                'answer' => 'Visit the Services page to browse available services and their listed prices. Prices shown are the displayed base prices for each service.',
            ],
            [
                'category' => 'Technicians',
                'question' => 'Will I know which technician is assigned?',
                'answer' => 'The service team manages technician assignments. Once an assignment is available, you can check your booking details or contact the team for further information.',
            ],
            [
                'category' => 'Account',
                'question' => 'Where can I find my previous bookings?',
                'answer' => 'Sign in using the customer account associated with your bookings and visit My Bookings. Your booking history is linked to your customer account.',
            ],
            [
                'category' => 'Support',
                'question' => 'What should I do if I need help?',
                'answer' => 'Visit our Contact Us page to send your question to the service team. If your enquiry concerns an existing booking, include your booking reference to help the team identify it.',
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

                        <details class="ff-faq-item">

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
                    Couldn't find the answer you were looking for?
                    Our team is here to help with services, bookings,
                    or any other enquiries. Get in touch with us.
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