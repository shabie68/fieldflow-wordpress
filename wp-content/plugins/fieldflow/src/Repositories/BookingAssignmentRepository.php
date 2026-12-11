<?php

namespace FieldFlow\Repositories;

defined('ABSPATH') || exit;

final class BookingAssignmentRepository
{
    private string $table;

    public function __construct()
    {
        global $wpdb;

        $this->table = $wpdb->prefix . 'booking_assignments';
    }

    /**
     * Create a booking assignment.
     */
    public function create(array $data): int|false
    {
        global $wpdb;

        $result = $wpdb->insert(
            $this->table,
            [
                'booking_id'    => $data['booking_id'],
                'technician_id' => $data['technician_id'],
                'assigned_by'   => $data['assigned_by'] ?? null,
                'assigned_at'   => $data['assigned_at'],
                'unassigned_at' => null,
                'notes'         => $data['notes'] ?? null,
            ],
            ['%d', '%d', '%d', '%s', '%s', '%s']
        );

        if ($result === false) {
            return false;
        }

        return (int) $wpdb->insert_id;
    }

    /**
     * Find the active assignment for a booking.
     */
    public function findActiveByBookingId(int $booking_id): ?object
    {
        global $wpdb;

        $sql = $wpdb->prepare(
            "SELECT *
            FROM {$this->table}
            WHERE booking_id = %d
            AND unassigned_at IS NULL
            ORDER BY id DESC
            LIMIT 1",
            $booking_id
        );

        $assignment = $wpdb->get_row($sql);

        return $assignment ?: null;
    }


    /**
     * Check whether a technician has another overlapping active booking.
     */
    public function hasScheduleConflict(
        int $technician_id,
        string $requested_date,
        string $requested_time,
        int $duration,
        int $exclude_booking_id = 0
    ): bool {
        global $wpdb;

        $bookings_table = $wpdb->prefix . 'bookings';

        $sql = $wpdb->prepare(
            "SELECT COUNT(*)
            FROM {$this->table} AS assignments
            INNER JOIN {$bookings_table} AS bookings
                ON bookings.id = assignments.booking_id
            WHERE assignments.technician_id = %d
            AND assignments.unassigned_at IS NULL
            AND bookings.id != %d
            AND bookings.requested_date = %s
            AND bookings.requested_time IS NOT NULL
            AND bookings.status IN ('assigned', 'in_progress')
            AND TIME_TO_SEC(bookings.requested_time) <
                TIME_TO_SEC(%s) + (%d * 60)
            AND TIME_TO_SEC(bookings.requested_time) +
                (bookings.estimated_duration * 60) >
                TIME_TO_SEC(%s)",
            $technician_id,
            $exclude_booking_id,
            $requested_date,
            $requested_time,
            $duration,
            $requested_time
        );

        return (int) $wpdb->get_var($sql) > 0;
    }


    /**
     * End the active assignment for a booking.
     */
    public function unassignActive(int $booking_id): bool
    {
        global $wpdb;

        $result = $wpdb->update(
            $this->table,
            [
                'unassigned_at' => current_time('mysql'),
            ],
            [
                'booking_id' => $booking_id,
                'unassigned_at' => null,
            ],
            ['%s'],
            ['%d', '%s']
        );

        return $result !== false;
    }

    /**
     * Retrieve assignment history for a booking.
     */
    public function findHistoryByBookingId(int $booking_id): array
    {
        global $wpdb;

        $sql = $wpdb->prepare(
            "SELECT *
            FROM {$this->table}
            WHERE booking_id = %d
            ORDER BY assigned_at DESC, id DESC",
            $booking_id
        );

        return $wpdb->get_results($sql) ?: [];
    }

    /**
     * Retrieve bookings assigned to a technician.
     */
    public function findBookingsByTechnicianId(
        int $technician_id,
        string $assignment_type = 'active'
    ): array {
        global $wpdb;

        $bookings_table = $wpdb->prefix . 'bookings';

        $where = '';

        if ($assignment_type === 'active') {
            $where = 'AND assignments.unassigned_at IS NULL';
        } elseif ($assignment_type === 'history') {
            $where = 'AND assignments.unassigned_at IS NOT NULL';
        }

        $sql = $wpdb->prepare(
            "SELECT
                bookings.*,
                assignments.assigned_at,
                assignments.unassigned_at,
                assignments.notes AS assignment_notes,
                customers.first_name,
                customers.last_name,
                customers.company_name,
                customers.customer_type
            FROM {$this->table} AS assignments
            INNER JOIN {$bookings_table} AS bookings
                ON bookings.id = assignments.booking_id
            INNER JOIN {$wpdb->prefix}customers AS customers
                ON customers.id = bookings.customer_id
            WHERE assignments.technician_id = %d
            {$where}
            ORDER BY bookings.requested_date DESC,
                    bookings.requested_time DESC,
                    bookings.id DESC",
            $technician_id
        );

        return $wpdb->get_results($sql) ?: [];
    }
}
