<?php

namespace FieldFlow\Repositories;

defined('ABSPATH') || exit;

final class BookingRepository
{
    private string $table;

    public function __construct()
    {
        global $wpdb;

        $this->table = $wpdb->prefix . 'bookings';
    }

    /**
     * Create a booking.
     *
     * Returns the booking ID or false on failure.
     */
    public function create(array $data): int|false
    {
        global $wpdb;

        $result = $wpdb->insert(
            $this->table,
            [
                'booking_number'      => $data['booking_number'],
                'customer_id'         => $data['customer_id'],
                'service_id'          => $data['service_id'],
                'customer_address_id' => $data['customer_address_id'] ?? null,

                'service_name'        => $data['service_name'],
                'service_price'       => $data['service_price'],
                'currency_code'       => $data['currency_code'] ?? 'PKR',
                'estimated_duration'  => $data['estimated_duration'],

                'address_line_1'      => $data['address_line_1'],
                'address_line_2'      => $data['address_line_2'] ?? null,
                'city'                => $data['city'],
                'state'               => $data['state'] ?? null,
                'postal_code'         => $data['postal_code'] ?? null,
                'country_code'        => $data['country_code'],

                'requested_date'      => $data['requested_date'],
                'requested_time'      => $data['requested_time'] ?? null,

                'status'              => $data['status'] ?? 'pending',
                'customer_notes'      => $data['customer_notes'] ?? null,
                'admin_notes'         => $data['admin_notes'] ?? null,

                'created_at'          => $data['created_at'],
                'updated_at'          => $data['updated_at'],
            ]
        );

        if ($result === false) {
            return false;
        }

        return (int) $wpdb->insert_id;
    }

    /**
     * Find a booking by ID.
     */
    public function find(int $booking_id): ?object
    {
        global $wpdb;

        $sql = $wpdb->prepare(
            "SELECT *
            FROM {$this->table}
            WHERE id = %d
            LIMIT 1",
            $booking_id
        );

        $booking = $wpdb->get_row($sql);

        return $booking ?: null;
    }

        /**
     * Find a booking belonging to a specific customer.
     */
    public function findByIdAndCustomerId(
        int $booking_id,
        int $customer_id
    ): ?object {
        global $wpdb;

        $sql = $wpdb->prepare(
            "SELECT *
            FROM {$this->table}
            WHERE id = %d
            AND customer_id = %d
            LIMIT 1",
            $booking_id,
            $customer_id
        );

        $booking = $wpdb->get_row($sql);

        return $booking ?: null;
    }

    /**
     * Find a booking by its unique booking number.
     */
    public function findByBookingNumber(string $booking_number): ?object
    {
        global $wpdb;

        $sql = $wpdb->prepare(
            "SELECT *
            FROM {$this->table}
            WHERE booking_number = %s
            LIMIT 1",
            $booking_number
        );

        $booking = $wpdb->get_row($sql);

        return $booking ?: null;
    }


    /**
     * Find a guest booking using its booking number and customer phone.
     *
     * Returns only fields safe for the guest tracking screen.
     */
    public function findGuestBookingByNumberAndPhone(
        string $booking_number,
        string $phone
    ): ?object {
        global $wpdb;

        $customers_table = $wpdb->prefix . 'customers';

        $sql = $wpdb->prepare(
            "SELECT
                b.booking_number,
                b.service_name,
                b.requested_date,
                b.requested_time,
                b.status
            FROM {$this->table} AS b
            INNER JOIN {$customers_table} AS c
                ON c.id = b.customer_id
            WHERE b.booking_number = %s
                AND c.phone = %s
            LIMIT 1",
            $booking_number,
            $phone
        );

        $booking = $wpdb->get_row($sql);

        return $booking ?: null;
    }


    /**
     * Retrieve all bookings belonging to a customer.
     */
    public function findByCustomerId(int $customer_id): array
    {
        global $wpdb;

        $sql = $wpdb->prepare(
            "SELECT *
            FROM {$this->table}
            WHERE customer_id = %d
            ORDER BY created_at DESC, id DESC",
            $customer_id
        );

        return $wpdb->get_results($sql) ?: [];
    }




    /**
     * Retrieve paginated bookings belonging to a customer.
     */
    public function paginateByCustomerId(
        int $customer_id,
        int $page = 1,
        int $per_page = 10,
        string $status = ''
    ): array {
        global $wpdb;

        $page = max(1, $page);
        $per_page = max(1, $per_page);
        $offset = ($page - 1) * $per_page;

        $allowed_statuses = [
            'pending',
            'confirmed',
            'assigned',
            'in_progress',
            'completed',
            'cancelled',
        ];

        $where = 'customer_id = %d';
        $params = [$customer_id];

        if (in_array($status, $allowed_statuses, true)) {
            $where .= ' AND status = %s';
            $params[] = $status;
        }

        $params[] = $per_page;
        $params[] = $offset;

        $sql = $wpdb->prepare(
            "SELECT *
            FROM {$this->table}
            WHERE {$where}
            ORDER BY requested_date DESC, id DESC
            LIMIT %d OFFSET %d",
            $params
        );

        return $wpdb->get_results($sql) ?: [];
    }

    /**
     * Count bookings belonging to a customer.
     */
    public function countByCustomerId(
        int $customer_id,
        string $status = ''
    ): int {
        global $wpdb;

        $allowed_statuses = [
            'pending',
            'confirmed',
            'assigned',
            'in_progress',
            'completed',
            'cancelled',
        ];

        $where = 'customer_id = %d';
        $params = [$customer_id];

        if (in_array($status, $allowed_statuses, true)) {
            $where .= ' AND status = %s';
            $params[] = $status;
        }

        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*)
                FROM {$this->table}
                WHERE {$where}",
                $params
            )
        );
    }

    /**
     * Get booking summary for a specific customer.
     */
    public function getCustomerBookingSummary(int $customer_id): object
    {
        global $wpdb;

        $sql = $wpdb->prepare(
            "SELECT
                COUNT(*) AS total_bookings,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END)
                    AS pending_bookings,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END)
                    AS completed_bookings
            FROM {$this->table}
            WHERE customer_id = %d",
            $customer_id
        );

        return $wpdb->get_row($sql) ?: (object) [
            'total_bookings' => 0,
            'pending_bookings' => 0,
            'completed_bookings' => 0,
        ];
    }



    /**
 * Update booking details.
 *
 * Returns true on success or false on database failure.
 */
public function update(int $booking_id, array $data): bool
{
    global $wpdb;

    $allowed_fields = [
        'requested_date',
        'requested_time',
        'customer_notes',
        'admin_notes',
        'customer_address_id',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'postal_code',
        'country_code',
    ];

    $update_data = [];

    foreach ($allowed_fields as $field) {
        if (array_key_exists($field, $data)) {
            $update_data[$field] = $data[$field];
        }
    }

    if (empty($update_data)) {
        return false;
    }

    $update_data['updated_at'] = current_time('mysql');

    $result = $wpdb->update(
        $this->table,
        $update_data,
        ['id' => $booking_id]
    );

    return $result !== false;
}

    /**
     * Update a booking's status.
     */

    public function updateStatus(int $booking_id, string $status): bool
    {
        global $wpdb;

        $data = [
            'status'     => $status,
            'updated_at' => current_time('mysql'),
        ];

        $formats = ['%s', '%s'];

        if ($status === 'completed') {
            $data['completed_at'] = current_time('mysql');
            $formats[] = '%s';
        }

        $result = $wpdb->update(
            $this->table,
            $data,
            ['id' => $booking_id],
            $formats,
            ['%d']
        );

        return $result !== false;
    }

    /**
     * Retrieve paginated bookings with optional search and status filters.
     */
    public function paginate(
        int $page = 1,
        int $per_page = 10,
        string $search = '',
        string $status = ''
    ): array {
        global $wpdb;

        $page = max(1, $page);
        $per_page = max(1, $per_page);
        $offset = ($page - 1) * $per_page;

        $where = ['1=1'];
        $params = [];

        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';

            $where[] = '(
                booking_number LIKE %s
                OR service_name LIKE %s
                OR city LIKE %s
            )';

            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $allowed_statuses = [
            'pending',
            'confirmed',
            'assigned',
            'in_progress',
            'completed',
            'cancelled',
        ];

        if (in_array($status, $allowed_statuses, true)) {
            $where[] = 'status = %s';
            $params[] = $status;
        }

        $sql = "SELECT *
            FROM {$this->table}
            WHERE " . implode(' AND ', $where) . "
            ORDER BY requested_date DESC, id DESC
            LIMIT %d OFFSET %d";

        $params[] = $per_page;
        $params[] = $offset;

        return $wpdb->get_results(
            $wpdb->prepare($sql, $params)
        ) ?: [];
    }

    /**
     * Count bookings using the same search and status filters.
     */
    public function count(
        string $search = '',
        string $status = ''
    ): int {
        global $wpdb;

        $where = ['1=1'];
        $params = [];

        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';

            $where[] = '(
                booking_number LIKE %s
                OR service_name LIKE %s
                OR city LIKE %s
            )';

            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $allowed_statuses = [
            'pending',
            'confirmed',
            'assigned',
            'in_progress',
            'completed',
            'cancelled',
        ];

        if (in_array($status, $allowed_statuses, true)) {
            $where[] = 'status = %s';
            $params[] = $status;
        }

        $sql = "SELECT COUNT(*)
            FROM {$this->table}
            WHERE " . implode(' AND ', $where);

        if (!empty($params)) {
            $sql = $wpdb->prepare($sql, $params);
        }

        return (int) $wpdb->get_var($sql);
    }

    /**
     * Get booking report summary for a requested date range.
     */
    public function getReportSummary(
        string $date_from = '',
        string $date_to = ''
    ): object {
        global $wpdb;

        $where = ['1=1'];
        $params = [];

        if ($date_from !== '') {
            $where[] = 'requested_date >= %s';
            $params[] = $date_from;
        }

        if ($date_to !== '') {
            $where[] = 'requested_date <= %s';
            $params[] = $date_to;
        }

        $sql = "
            SELECT
                COUNT(*) AS total_bookings,

                SUM(CASE
                    WHEN status = 'pending' THEN 1
                    ELSE 0
                END) AS pending_bookings,

                SUM(CASE
                    WHEN status = 'confirmed' THEN 1
                    ELSE 0
                END) AS confirmed_bookings,

                SUM(CASE
                    WHEN status = 'assigned' THEN 1
                    ELSE 0
                END) AS assigned_bookings,

                SUM(CASE
                    WHEN status = 'in_progress' THEN 1
                    ELSE 0
                END) AS in_progress_bookings,

                SUM(CASE
                    WHEN status = 'completed' THEN 1
                    ELSE 0
                END) AS completed_bookings,

                SUM(CASE
                    WHEN status = 'cancelled' THEN 1
                    ELSE 0
                END) AS cancelled_bookings,

                COUNT(DISTINCT currency_code) AS currency_count

            FROM {$this->table}
            WHERE " . implode(' AND ', $where);

        if (!empty($params)) {
            $sql = $wpdb->prepare($sql, $params);
        }

        return $wpdb->get_row($sql) ?: (object) [];
    }

    /**
     * Get booking value grouped by currency.
     */
    public function getReportValuesByCurrency(
        string $date_from = '',
        string $date_to = ''
    ): array {
        global $wpdb;

        $where = ['1=1'];
        $params = [];

        if ($date_from !== '') {
            $where[] = 'requested_date >= %s';
            $params[] = $date_from;
        }

        if ($date_to !== '') {
            $where[] = 'requested_date <= %s';
            $params[] = $date_to;
        }

        $sql = "
            SELECT
                currency_code,
                COALESCE(SUM(service_price), 0) AS total_value
            FROM {$this->table}
            WHERE " . implode(' AND ', $where) . "
            GROUP BY currency_code
            ORDER BY currency_code ASC
        ";

        if (!empty($params)) {
            $sql = $wpdb->prepare($sql, $params);
        }

        return $wpdb->get_results($sql) ?: [];
    }

    /**
     * Retrieve bookings for reports with date and status filters.
     */
    public function getReportBookings(
        string $date_from = '',
        string $date_to = '',
        string $status = ''
    ): array {
        global $wpdb;

        $where = ['1=1'];
        $params = [];

        if ($date_from !== '') {
            $where[] = 'requested_date >= %s';
            $params[] = $date_from;
        }

        if ($date_to !== '') {
            $where[] = 'requested_date <= %s';
            $params[] = $date_to;
        }

        $allowed_statuses = [
            'pending',
            'confirmed',
            'assigned',
            'in_progress',
            'completed',
            'cancelled',
        ];

        if (in_array($status, $allowed_statuses, true)) {
            $where[] = 'status = %s';
            $params[] = $status;
        }

        $sql = "
            SELECT
                id,
                booking_number,
                customer_id,
                service_name,
                service_price,
                currency_code,
                requested_date,
                requested_time,
                city,
                status,
                created_at
            FROM {$this->table}
            WHERE " . implode(' AND ', $where) . "
            ORDER BY requested_date DESC, id DESC
        ";

        if (!empty($params)) {
            $sql = $wpdb->prepare($sql, $params);
        }

        return $wpdb->get_results($sql) ?: [];
    }
}
