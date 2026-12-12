<?php

namespace FieldFlow\Services;

defined('ABSPATH') || exit;

use FieldFlow\Repositories\BookingRepository;
use FieldFlow\Repositories\CustomerRepository;
use FieldFlow\Repositories\CustomerAddressRepository;
use FieldFlow\Repositories\ServiceRepository;
use FieldFlow\Services\NotificationService;

final class BookingService
{
    private NotificationService $notifications;

    public function __construct(
        private BookingRepository $bookings,
        private CustomerRepository $customers,
        private CustomerAddressRepository $addresses,
        private ServiceRepository $services,
        ?NotificationService $notifications = null
    ) {
        $this->notifications = $notifications ?? new NotificationService(
            $this->bookings,
            $this->customers
        );
    }

    /**
     * Create a booking.
     *
     * Returns the booking ID or WP_Error on failure.
     */
    public function create(array $data): int|\WP_Error
    {
        $customer_id = absint($data['customer_id'] ?? 0);
        $service_id = absint($data['service_id'] ?? 0);
        $address_id = absint($data['customer_address_id'] ?? 0);

        // Validate customer.
        $customer = $this->customers->find($customer_id);

        if (!$customer || $customer->status !== 'active') {
            return new \WP_Error(
                'invalid_booking_customer',
                'The selected customer does not exist or is inactive.'
            );
        }

        // Validate service.
        $service = $this->services->find($service_id);

        if (!$service || $service->status !== 'active') {
            return new \WP_Error(
                'invalid_booking_service',
                'The selected service does not exist or is inactive.'
            );
        }

        // Validate customer address.
        $address = $this->addresses->find($address_id);

        if (!$address || (int) $address->customer_id !== $customer_id) {
            return new \WP_Error(
                'invalid_booking_address',
                'The selected address does not belong to this customer.'
            );
        }

        // Validate requested date.
        $requested_date = sanitize_text_field(
            $data['requested_date'] ?? ''
        );

        $date = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $requested_date
        );

        $date_errors = \DateTimeImmutable::getLastErrors();

        if (
            !$date ||
            ($date_errors !== false && (
                $date_errors['warning_count'] > 0 ||
                $date_errors['error_count'] > 0
            )) ||
            $date->format('Y-m-d') !== $requested_date ||
            $requested_date < current_time('Y-m-d')
        ) {
            return new \WP_Error(
                'invalid_booking_date',
                'Please provide a valid date that is not in the past.'
            );
        }

        // Validate optional requested time.
        $requested_time = sanitize_text_field(
            $data['requested_time'] ?? ''
        );

        if (
            $requested_time !== '' &&
            preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $requested_time) !== 1
        ) {
            return new \WP_Error(
                'invalid_booking_time',
                'Please provide a valid time in HH:MM format.'
            );
        }

        // Generate a unique booking reference.
        $booking_prefix = SettingsService::get('booking_prefix') ?: 'FF';

        $booking_number = strtoupper($booking_prefix) . '-' . strtoupper(
            wp_generate_password(12, false, false)
        );

        // Prepare booking snapshots from trusted database records.
        $now = current_time('mysql');

        $booking_id = $this->bookings->create([
            'booking_number' => $booking_number,
            'customer_id' => $customer_id,
            'service_id' => $service_id,
            'customer_address_id' => $address_id,

            'service_name' => $service->name,
            'service_price' => $service->base_price,
            'currency_code' => SettingsService::get('currency_code') ?: 'PKR',
            'estimated_duration' => (int) $service->estimated_duration,

            'address_line_1' => $address->address_line_1,
            'address_line_2' => $address->address_line_2,
            'city' => $address->city,
            'state' => $address->state,
            'postal_code' => $address->postal_code,
            'country_code' => $address->country_code,

            'requested_date' => $requested_date,
            'requested_time' => $requested_time !== ''
                ? $requested_time . ':00'
                : null,

            'status' => 'pending',
            'customer_notes' => sanitize_textarea_field(
                $data['customer_notes'] ?? ''
            ),
            'admin_notes' => null,

            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (!$booking_id) {
            return new \WP_Error(
                'booking_creation_failed',
                'The booking could not be created. Please try again.'
            );
        }

        return $booking_id;
    }

        /**
     * Update a pending booking.
     *
     * Returns true on success or WP_Error on failure.
     */
    public function update(int $booking_id, array $data): bool|\WP_Error
    {
        $booking = $this->bookings->find($booking_id);

        if (!$booking) {
            return new \WP_Error(
                'booking_not_found',
                'The requested booking was not found.'
            );
        }

        if ($booking->status !== 'pending') {
            return new \WP_Error(
                'booking_not_editable',
                'Only pending bookings can be edited.'
            );
        }

        // Validate requested date.
        $requested_date = sanitize_text_field(
            $data['requested_date'] ?? ''
        );

        $date = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $requested_date
        );

        $date_errors = \DateTimeImmutable::getLastErrors();

        if (
            !$date ||
            ($date_errors !== false && (
                $date_errors['warning_count'] > 0 ||
                $date_errors['error_count'] > 0
            )) ||
            $date->format('Y-m-d') !== $requested_date ||
            $requested_date < current_time('Y-m-d')
        ) {
            return new \WP_Error(
                'invalid_booking_date',
                'Please provide a valid date that is not in the past.'
            );
        }

        // Validate optional requested time.
        $requested_time = sanitize_text_field(
            $data['requested_time'] ?? ''
        );

        if (
            $requested_time !== '' &&
            preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $requested_time) !== 1
        ) {
            return new \WP_Error(
                'invalid_booking_time',
                'Please provide a valid time in HH:MM format.'
            );
        }

        $update_data = [
            'requested_date' => $requested_date,
            'requested_time' => $requested_time !== ''
                ? $requested_time . ':00'
                : null,
            'customer_notes' => sanitize_textarea_field(
                $data['customer_notes'] ?? ''
            ),
        ];

        // Optionally update the address.
        if (isset($data['customer_address_id'])) {
            $address_id = absint($data['customer_address_id']);

            $address = $this->addresses->find($address_id);

            if (
                !$address ||
                (int) $address->customer_id !== (int) $booking->customer_id
            ) {
                return new \WP_Error(
                    'invalid_booking_address',
                    'The selected address does not belong to this customer.'
                );
            }

            $update_data['customer_address_id'] = $address_id;

            $update_data['address_line_1'] = $address->address_line_1;
            $update_data['address_line_2'] = $address->address_line_2;
            $update_data['city'] = $address->city;
            $update_data['state'] = $address->state;
            $update_data['postal_code'] = $address->postal_code;
            $update_data['country_code'] = $address->country_code;
        }

        $updated = $this->bookings->update(
            $booking_id,
            $update_data
        );

        if (!$updated) {
            return new \WP_Error(
                'booking_update_failed',
                'The booking could not be updated.'
            );
        }

        return true;
    }

    /**
     * Update booking status using valid transitions.
     *
     * Returns true on success or WP_Error on failure.
     */
    public function updateStatus(int $booking_id, string $new_status): bool|\WP_Error
    {
        $booking = $this->bookings->find($booking_id);

        if (!$booking) {
            return new \WP_Error(
                'booking_not_found',
                'The requested booking was not found.'
            );
        }

        $transitions = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['assigned', 'cancelled'],
            'assigned' => ['in_progress', 'cancelled'],
            'in_progress' => ['completed'],
            'completed' => [],
            'cancelled' => [],
        ];

        if (!isset($transitions[$booking->status])) {
            return new \WP_Error(
                'invalid_current_booking_status',
                'The current booking status is invalid.'
            );
        }

        if (!in_array($new_status, $transitions[$booking->status], true)) {
            return new \WP_Error(
                'invalid_booking_status_transition',
                sprintf(
                    'A booking cannot move from %s to %s.',
                    $booking->status,
                    $new_status
                )
            );
        }

        if (!$this->bookings->updateStatus($booking_id, $new_status)) {
            return new \WP_Error(
                'booking_status_update_failed',
                'The booking status could not be updated.'
            );
        }

        // Notify the customer when their booking is confirmed.
        if ($new_status === 'confirmed') {
            $this->notifications->sendBookingConfirmation($booking_id);
        }

        // Notify the customer when their booking is cancelled.
        if ($new_status === 'cancelled') {
            $this->notifications->sendBookingCancellationNotification($booking_id);
        }

        // Notify the customer when the job is completed.
        if ($new_status === 'completed') {
            $this->notifications->sendJobCompletedNotification($booking_id);
        }

        return true;
    }
}
