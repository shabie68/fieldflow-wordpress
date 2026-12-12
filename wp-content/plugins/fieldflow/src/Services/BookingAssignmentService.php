<?php

namespace FieldFlow\Services;

use FieldFlow\Repositories\BookingAssignmentRepository;
use FieldFlow\Repositories\BookingRepository;
use FieldFlow\Repositories\TechnicianRepository;
use FieldFlow\Repositories\CustomerRepository;
use FieldFlow\Services\NotificationService;

defined('ABSPATH') || exit;

final class BookingAssignmentService
{
    public function __construct(
        private BookingAssignmentRepository $assignments,
        private BookingRepository $bookings,
        private TechnicianRepository $technicians,
        private BookingService $booking_service
    ) {
    }

    /**
     * Assign or reassign a technician to a booking.
     *
     * Returns true on success or WP_Error on failure.
     */
    public function assign(
        int $booking_id,
        int $technician_id,
        string $notes = ''
    ): true|\WP_Error {
        global $wpdb;

        // Validate booking.
        $booking = $this->bookings->find($booking_id);

        if (!$booking) {
            return new \WP_Error(
                'booking_not_found',
                'The requested booking does not exist.'
            );
        }

        if (in_array($booking->status, ['completed', 'cancelled'], true)) {
            return new \WP_Error(
                'booking_not_assignable',
                'Completed or cancelled bookings cannot be assigned.'
            );
        }

        if ($booking->status === 'pending') {
            return new \WP_Error(
                'booking_not_confirmed',
                'Please confirm the booking before assigning a technician.'
            );
        }

        // Validate technician.
        $technician = $this->technicians->find($technician_id);

        if (!$technician) {
            return new \WP_Error(
                'technician_not_found',
                'The selected technician does not exist.'
            );
        }

        if ($technician->status !== 'active') {
            return new \WP_Error(
                'technician_inactive',
                'Only active technicians can be assigned.'
            );
        }

        // Start transaction.
        if ($wpdb->query('START TRANSACTION') === false) {
            return new \WP_Error(
                'assignment_transaction_failed',
                'Could not start the assignment transaction.'
            );
        }

        // Retrieve the current assignment inside the transaction.
        $current = $this->assignments->findActiveByBookingId(
            $booking_id
        );

        // Avoid duplicate history for the same technician.
        if (
            $current &&
            (int) $current->technician_id === $technician_id
        ) {
            $wpdb->query('COMMIT');

            return true;
        }

        if (!empty($booking->requested_time)) {
            $has_conflict = $this->assignments->hasScheduleConflict(
                $technician_id,
                $booking->requested_date,
                $booking->requested_time,
                (int) $booking->estimated_duration,
                $booking_id
            );

            if ($has_conflict) {
                $wpdb->query('ROLLBACK');

                return new \WP_Error(
                    'technician_schedule_conflict',
                    'This technician already has another booking scheduled during that time.'
                );
            }
        }

        // End the previous assignment.
        if ($current) {
            $unassigned = $this->assignments->unassignActive(
                $booking_id
            );

            if (!$unassigned) {
                $wpdb->query('ROLLBACK');

                return new \WP_Error(
                    'assignment_update_failed',
                    'Could not end the previous technician assignment.'
                );
            }
        }

        // Create the new assignment.
        $assignment_id = $this->assignments->create([
            'booking_id'    => $booking_id,
            'technician_id' => $technician_id,
            'assigned_by'   => get_current_user_id(),
            'assigned_at'   => current_time('mysql'),
            'notes'         => $notes,
        ]);

        if (!$assignment_id) {
            $wpdb->query('ROLLBACK');

            return new \WP_Error(
                'assignment_create_failed',
                'Could not create the technician assignment.'
            );
        }

        // Move confirmed bookings to assigned status.
        if ($booking->status === 'confirmed') {
            $status_updated = $this->booking_service->updateStatus(
                $booking_id,
                'assigned'
            );

            if (is_wp_error($status_updated) || $status_updated === false) {
                $wpdb->query('ROLLBACK');

                if (is_wp_error($status_updated)) {
                    return $status_updated;
                }

                return new \WP_Error(
                    'booking_status_update_failed',
                    'Could not update the booking status.'
                );
            }
        }

        // Commit all changes.
        if ($wpdb->query('COMMIT') === false) {
            $wpdb->query('ROLLBACK');

            return new \WP_Error(
                'assignment_commit_failed',
                'Could not save the technician assignment.'
            );
        }

        // Notify the newly assigned technician.
        $notification_service = new NotificationService(
            $this->bookings,
            new CustomerRepository(),
            $this->technicians
        );

        $notification_service->sendTechnicianAssignmentNotification(
            $booking_id,
            $technician_id
        );

        // Notify the customer about the assigned technician.
        $notification_service->sendCustomerAssignmentNotification(
            $booking_id,
            $technician_id
        );

        return true;
    }
}
