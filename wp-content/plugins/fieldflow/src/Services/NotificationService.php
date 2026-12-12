<?php

namespace FieldFlow\Services;

defined('ABSPATH') || exit;

use FieldFlow\Repositories\BookingRepository;
use FieldFlow\Repositories\CustomerRepository;
use FieldFlow\Repositories\TechnicianRepository;
use FieldFlow\Repositories\NotificationRepository;
use FieldFlow\Services\SettingsService;

final class NotificationService
{
    private BookingRepository $bookings;

    private CustomerRepository $customers;

    private TechnicianRepository $technicians;

    private NotificationRepository $notification_logs;

    public function __construct(
        BookingRepository $bookings,
        CustomerRepository $customers,
        ?TechnicianRepository $technicians = null
    ) {
        $this->bookings = $bookings;
        $this->customers = $customers;
        $this->technicians = $technicians ?? new TechnicianRepository();
        $this->notification_logs = new NotificationRepository();
    }

    /**
     * Send booking confirmation to the customer.
     */
    public function sendBookingConfirmation(int $booking_id): bool
    {
        $booking = $this->bookings->find($booking_id);

        if (!$booking) {
            return false;
        }

        $customer = $this->customers->find(
            (int) $booking->customer_id
        );

        if (
            !$customer ||
            !is_email($customer->email)
        ) {
            return false;
        }

        $customer_name = $customer->customer_type === 'company'
            ? $customer->company_name
            : trim($customer->first_name . ' ' . $customer->last_name);

        $subject = 'Your FieldFlow Booking Confirmation';

        $message = sprintf(
            "Hello %s,\n\nYour booking has been successfully created.\n\nBooking Number: %s\nService: %s\nRequested Date: %s\nRequested Time: %s\nStatus: %s\n\nThank you for choosing FieldFlow.",
            $customer_name,
            $booking->booking_number,
            $booking->service_name,
            $booking->requested_date,
            $booking->requested_time ?: 'Not specified',
            ucfirst(str_replace('_', ' ', $booking->status))
        );

        return $this->sendAndLog(
            $booking_id,
            $customer->email,
            'booking_confirmation',
            $subject,
            $message
        );
    }

    /**
     * Send cancel booking to the customer.
     */
    public function sendBookingCancellationNotification(int $booking_id): bool
    {
        $booking = $this->bookings->find($booking_id);

        if (!$booking) {
            return false;
        }

        $customer = $this->customers->find($booking->customer_id);

        if (!$customer || !is_email($customer->email)) {
            return false;
        }

        $customer_name = $customer->customer_type === 'company'
            ? $customer->company_name
            : trim($customer->first_name . ' ' . $customer->last_name);

        $subject = sprintf(
            'Booking Cancelled - %s',
            $booking->booking_number
        );

        $message = sprintf(
            "Hello %s,\n\nYour booking has been cancelled.\n\nBooking Number: %s\nService: %s\nRequested Date: %s\nRequested Time: %s\n\nIf you have questions, please contact us.",
            $customer_name,
            $booking->booking_number,
            $booking->service_name,
            $booking->requested_date,
            $booking->requested_time
        );

        return $this->sendAndLog(
            $booking_id,
            $customer->email,
            'booking_cancellation',
            $subject,
            $message
        );
    }

    /**
     * Send job completion booking to the customer.
     */

    public function sendJobCompletedNotification(int $booking_id): bool
    {
        $booking = $this->bookings->find($booking_id);

        if (!$booking) {
            return false;
        }

        $customer = $this->customers->find($booking->customer_id);

        if (!$customer || !is_email($customer->email)) {
            return false;
        }

        $customer_name = $customer->customer_type === 'company'
            ? $customer->company_name
            : trim($customer->first_name . ' ' . $customer->last_name);

        $subject = sprintf(
            'Service Completed - %s',
            $booking->booking_number
        );

        $message = sprintf(
            "Hello %s,\n\nYour requested service has been successfully completed.\n\nBooking Number: %s\nService: %s\nCompleted Date: %s\n\nThank you for choosing FieldFlow.",
            $customer_name,
            $booking->booking_number,
            $booking->service_name,
            current_time('mysql')
        );

        return $this->sendAndLog(
            $booking_id,
            $customer->email,
            'job_completed',
            $subject,
            $message
        );
    }


    /**
     * Send a new booking notification to the administrator.
     */
    public function sendAdminBookingNotification(int $booking_id): bool
    {
        $booking = $this->bookings->find($booking_id);

        if (!$booking) {
            return false;
        }

        $admin_email = SettingsService::get('admin_notification_email')
                        ?: get_option('admin_email');

        if (!is_email($admin_email)) {
            return false;
        }

        $subject = 'New FieldFlow Booking Received';

        $message = sprintf(
            "A new booking has been created.\n\nBooking Number: %s\nService: %s\nRequested Date: %s\nRequested Time: %s\nStatus: %s\n\nPlease review this booking in the FieldFlow admin dashboard.",
            $booking->booking_number,
            $booking->service_name,
            $booking->requested_date,
            $booking->requested_time ?: 'Not specified',
            ucfirst(str_replace('_', ' ', $booking->status))
        );

        return $this->sendAndLog(
            $booking_id,
            $admin_email,
            'admin_booking_notification',
            $subject,
            $message
        );
    }


    /**
     * Notify a technician when a booking is assigned.
     */
    public function sendTechnicianAssignmentNotification(
        int $booking_id,
        int $technician_id,
        ?string $recipient_override = null
    ): bool {
        $booking = $this->bookings->find($booking_id);

        if (!$booking) {
            return false;
        }

        $technician = $this->technicians->find($technician_id);

        if (!$technician) {
            return false;
        }

        $recipient = $recipient_override ?? $technician->email;

        if (!is_email($recipient)) {
            return false;
        }

        $customer = $this->customers->find(
            (int) $booking->customer_id
        );

        $customer_name = 'Not available';

        if ($customer) {
            $customer_name = $customer->customer_type === 'company'
                ? $customer->company_name
                : trim($customer->first_name . ' ' . $customer->last_name);
        }

        $address = implode(', ', array_filter([
            $booking->address_line_1,
            $booking->address_line_2,
            $booking->city,
            $booking->state,
            $booking->postal_code,
            $booking->country_code,
        ]));

        $technician_name = trim(
            $technician->first_name . ' ' . $technician->last_name
        );

        $subject = 'New Job Assigned - ' . $booking->booking_number;

        $message = sprintf(
            "Hello %s,\n\nA new job has been assigned to you.\n\nBooking Number: %s\nCustomer: %s\nService: %s\nScheduled Date: %s\nScheduled Time: %s\nCustomer Address: %s\n\nPlease review the job details in the FieldFlow dashboard.",
            $technician_name,
            $booking->booking_number,
            $customer_name,
            $booking->service_name,
            $booking->requested_date,
            $booking->requested_time ?: 'Not specified',
            $address ?: 'Not available'
        );

        return $this->sendAndLog(
            $booking_id,
            $recipient,
            'technician_assignment',
            $subject,
            $message,
            $technician_id
        );
    }


    /**
     * Notify the customer when a technician is assigned.
     */
    public function sendCustomerAssignmentNotification(
        int $booking_id,
        int $technician_id,
        ?string $recipient_override = null
    ): bool {
        $booking = $this->bookings->find($booking_id);

        if (!$booking) {
            return false;
        }

        $customer = $this->customers->find(
            (int) $booking->customer_id
        );

        if (!$customer) {
            return false;
        }

        $recipient = $recipient_override ?? $customer->email;

        if (!is_email($recipient)) {
            return false;
        }

        $technician = $this->technicians->find($technician_id);

        if (!$technician) {
            return false;
        }

        $customer_name = $customer->customer_type === 'company'
            ? $customer->company_name
            : trim($customer->first_name . ' ' . $customer->last_name);

        $technician_name = trim(
            $technician->first_name . ' ' . $technician->last_name
        );

        $subject = 'Technician Assigned - ' . $booking->booking_number;

        $message = sprintf(
            "Hello %s,\n\nA technician has been assigned to your FieldFlow booking.\n\nBooking Number: %s\nService: %s\nTechnician: %s\nScheduled Date: %s\nScheduled Time: %s\n\nThank you for choosing FieldFlow.",
            $customer_name,
            $booking->booking_number,
            $booking->service_name,
            $technician_name,
            $booking->requested_date,
            $booking->requested_time ?: 'Not specified'
        );

        return $this->sendAndLog(
            $booking_id,
            $recipient,
            'customer_assignment',
            $subject,
            $message,
            $technician_id
        );
    }


    /**
     * Retry a previously failed notification.
     */
    public function retryNotification(int $notification_id): bool
    {
        $notification = $this->notification_logs->find($notification_id);

        if (!$notification || $notification->status !== 'failed') {
            return false;
        }

        if (!$this->notification_logs->claimForRetry($notification_id)) {
            return false;
        }

        try {
            $booking_id = (int) $notification->booking_id;

            if ($booking_id <= 0) {
                $this->notification_logs->releaseFailedRetry($notification_id);
                return false;
            }

            $success = match ($notification->notification_type) {
                'booking_confirmation' =>
                    $this->sendBookingConfirmation($booking_id),

                'booking_cancellation' =>
                    $this->sendBookingCancellationNotification($booking_id),

                'job_completed' =>
                    $this->sendJobCompletedNotification($booking_id),

                'admin_booking_notification' =>
                    $this->sendAdminBookingNotification($booking_id),

                'technician_assignment' =>
                    $this->retryTechnicianAssignment($booking_id, $notification_id),

                'customer_assignment' =>
                    $this->retryCustomerAssignment($booking_id, $notification_id),

                default => false,
            };

            if ($success) {
                $this->notification_logs->completeRetry($notification_id);
            } else {
                $this->notification_logs->releaseFailedRetry($notification_id);
            }

            return $success;
        } catch (\Throwable $exception) {
            $this->notification_logs->releaseFailedRetry($notification_id);

            throw $exception;
        }
    }


    /**
     * Send an email and record its delivery result.
     */
    private function sendAndLog(
        int $booking_id,
        string $recipient,
        string $type,
        string $subject,
        string $message,
        ?int $technician_id = null
    ): bool {

                // Respect the global notification setting.
        if (!SettingsService::get('notifications_enabled')) {
            $this->notification_logs->create([
                'booking_id' => $booking_id,
                'technician_id' => $technician_id,
                'recipient_email' => $recipient,
                'notification_type' => $type,
                'subject' => $subject,
                'status' => 'skipped',
                'error_message' => 'Email notifications are disabled in FieldFlow settings.',
            ]);

            return true;
        }
        $mail_error = null;

        $error_handler = static function ($error) use (&$mail_error): void {
            if ($error instanceof \WP_Error) {
                $mail_error = $error->get_error_message();
            }
        };

        add_action('wp_mail_failed', $error_handler);

        try {
            $sent = wp_mail($recipient, $subject, $message);
        } finally {
            remove_action('wp_mail_failed', $error_handler);
        }

        $this->notification_logs->create([
            'booking_id' => $booking_id,
            'technician_id' => $technician_id,
            'recipient_email' => $recipient,
            'notification_type' => $type,
            'subject' => $subject,
            'status' => $sent ? 'sent' : 'failed',
            'error_message' => $sent
                ? null
                : ($mail_error ?: 'WordPress mail delivery failed.'),
        ]);

        return $sent;
    }

    /**
     * Retry a failed technician assignment notification.
     */
    private function retryTechnicianAssignment(
        int $booking_id,
        int $notification_id
    ): bool {
        $notification = $this->notification_logs->find($notification_id);

        if (
            !$notification ||
            (int) $notification->technician_id <= 0
        ) {
            return false;
        }

        return $this->sendTechnicianAssignmentNotification(
            $booking_id,
            (int) $notification->technician_id,
            $notification->recipient_email
        );
    }

    /**
     * Retry a failed customer assignment notification.
     */
    private function retryCustomerAssignment(
        int $booking_id,
        int $notification_id
    ): bool {
        $notification = $this->notification_logs->find($notification_id);

        if (
            !$notification ||
            (int) $notification->technician_id <= 0
        ) {
            return false;
        }

        return $this->sendCustomerAssignmentNotification(
            $booking_id,
            (int) $notification->technician_id,
            $notification->recipient_email
        );
    }


}