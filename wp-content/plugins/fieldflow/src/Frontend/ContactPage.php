<?php

namespace FieldFlow\Frontend;

use FieldFlow\Services\SettingsService;

defined('ABSPATH') || exit;

final class ContactPage
{
    public function register(): void
    {
        add_shortcode('fieldflow_contact_page', [$this, 'render']);

        add_action(
            'admin_post_fieldflow_contact',
            [$this, 'handleSubmission']
        );

        add_action(
            'admin_post_nopriv_fieldflow_contact',
            [$this, 'handleSubmission']
        );
    }

    public function handleSubmission(): void
    {
        if (
            !isset($_POST['fieldflow_contact_nonce'])
            || !wp_verify_nonce(
                sanitize_text_field(
                    wp_unslash($_POST['fieldflow_contact_nonce'])
                ),
                'fieldflow_contact'
            )
        ) {
            wp_die(
                esc_html__('Invalid form submission. Please try again.'),
                '',
                ['response' => 403]
            );
        }

        // Honeypot: silently reject automated spam.
        if (!empty($_POST['website'])) {
            $this->redirect('success');
        }

        $name = sanitize_text_field(
            wp_unslash($_POST['name'] ?? '')
        );

        $email = sanitize_email(
            wp_unslash($_POST['email'] ?? '')
        );

        $subject = sanitize_text_field(
            wp_unslash($_POST['subject'] ?? '')
        );

        $message = sanitize_textarea_field(
            wp_unslash($_POST['message'] ?? '')
        );

        if (
            $name === ''
            || !is_email($email)
            || $subject === ''
            || $message === ''
            || strlen($message) > 10000
        ) {
            $this->redirect('invalid');
        }

        $recipient = SettingsService::get('business_email');

        if (!is_email($recipient)) {
            $recipient = SettingsService::get(
                'admin_notification_email'
            );
        }

        if (!is_email($recipient)) {
            $this->redirect('error');
        }

        $business_name = SettingsService::get('business_name');

        $email_subject = sprintf(
            '[%s] Contact enquiry: %s',
            $business_name ?: 'FieldFlow',
            $subject
        );

        $email_body = implode("\n", [
            'New contact enquiry',
            '',
            'Name: ' . $name,
            'Email: ' . $email,
            'Subject: ' . $subject,
            '',
            'Message:',
            $message,
        ]);

        $headers = [
            'Reply-To: ' . $name . ' <' . $email . '>',
        ];

        $sent = wp_mail(
            $recipient,
            $email_subject,
            $email_body,
            $headers
        );

        $this->redirect($sent ? 'success' : 'error');
    }

    private function redirect(string $status): void
    {
        wp_safe_redirect(
            add_query_arg(
                'fieldflow_contact',
                $status,
                home_url('/contact-us/')
            )
        );

        exit;
    }

    public function render(): string
    {
        $business_name = SettingsService::get('business_name');
        $business_email = SettingsService::get('business_email');
        $business_phone = SettingsService::get('business_phone');
        $business_address = SettingsService::get('business_address');

        $status = sanitize_key(
            wp_unslash($_GET['fieldflow_contact'] ?? '')
        );

        ob_start();
        ?>

        <main class="ff-contact-page">

            <section class="ff-contact-hero">
                <span class="fieldflow-eyebrow">GET IN TOUCH</span>

                <h1>We'd Love to Hear From You.</h1>

                <p>
                    Have a question about our services or an existing
                    booking? Send us a message and we'll get back to you.
                </p>
            </section>

            <section class="ff-contact-content">

                <div class="ff-contact-info">

                    <span class="fieldflow-eyebrow">CONTACT INFORMATION</span>

                    <h2>We're Here to Help</h2>

                    <p>
                        Have a question about our services or an existing
                        booking? Reach out using the contact details below
                        or send us a message through the form.
                    </p>

                    <?php if ($business_name) : ?>
                        <div class="ff-contact-detail">
                            <span class="ff-contact-detail-icon">F</span>
                            <div>
                                <strong>Business</strong>
                                <span>
                                    <?php echo esc_html($business_name); ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($business_email) : ?>
                        <div class="ff-contact-detail">
                            <span class="ff-contact-detail-icon">@</span>
                            <div>
                                <strong>Email</strong>
                                <a href="mailto:<?php echo esc_attr($business_email); ?>">
                                    <?php echo esc_html($business_email); ?>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($business_phone) : ?>
                        <div class="ff-contact-detail">
                            <span class="ff-contact-detail-icon">☎</span>
                            <div>
                                <strong>Phone</strong>
                                <a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $business_phone)); ?>">
                                    <?php echo esc_html($business_phone); ?>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($business_address) : ?>
                        <div class="ff-contact-detail">
                            <span class="ff-contact-detail-icon">⌖</span>
                            <div>
                                <strong>Address</strong>
                                <span>
                                    <?php echo nl2br(esc_html($business_address)); ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>

                <div class="ff-contact-form-card">

                    <h2>Send Us a Message</h2>

                    <p>
                        Share your question or enquiry using the form below.
                        Please provide as much detail as possible so we can
                        assist you.
                    </p>

                    <?php if ($status === 'success') : ?>
                        <div class="ff-contact-notice ff-contact-success" role="status">
                            Your message has been submitted successfully.
                        </div>
                    <?php elseif ($status === 'invalid') : ?>
                        <div class="ff-contact-notice ff-contact-error" role="alert">
                            Please check your details and complete all fields correctly.
                        </div>
                    <?php elseif ($status === 'error') : ?>
                        <div class="ff-contact-notice ff-contact-error" role="alert">
                            We couldn't send your message. Please try again later or contact us by email.
                        </div>
                    <?php endif; ?>

                    <form method="post"
                          action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                          class="ff-contact-form">

                        <input type="hidden"
                               name="action"
                               value="fieldflow_contact">

                        <?php wp_nonce_field(
                            'fieldflow_contact',
                            'fieldflow_contact_nonce'
                        ); ?>

                        <div class="ff-contact-honeypot" aria-hidden="true">
                            <label for="ff-contact-website">
                                Leave this field empty
                            </label>
                            <input type="text"
                                   id="ff-contact-website"
                                   name="website"
                                   tabindex="-1"
                                   autocomplete="off">
                        </div>

                        <div class="ff-contact-field">
                            <label for="ff-contact-name">Your Name *</label>
                            <input type="text"
                                   id="ff-contact-name"
                                   name="name"
                                   maxlength="150"
                                   required>
                        </div>

                        <div class="ff-contact-field">
                            <label for="ff-contact-email">Email Address *</label>
                            <input type="email"
                                   id="ff-contact-email"
                                   name="email"
                                   maxlength="254"
                                   required>
                        </div>

                        <div class="ff-contact-field">
                            <label for="ff-contact-subject">Subject *</label>
                            <input type="text"
                                   id="ff-contact-subject"
                                   name="subject"
                                   maxlength="200"
                                   required>
                        </div>

                        <div class="ff-contact-field">
                            <label for="ff-contact-message">Your Message *</label>
                            <textarea id="ff-contact-message"
                                      name="message"
                                      rows="6"
                                      maxlength="10000"
                                      required></textarea>
                        </div>

                        <button type="submit" class="fieldflow-button">
                            Send Message
                        </button>

                    </form>

                </div>

            </section>

        </main>

        <?php

        return (string) ob_get_clean();
    }
}
