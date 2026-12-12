<?php

namespace FieldFlow\Repositories;

defined('ABSPATH') || exit;

final class TechnicianRepository
{
    private \wpdb $db;

    private string $table;

    public function __construct()
    {
        global $wpdb;

        $this->db = $wpdb;
        $this->table = $wpdb->prefix . 'technicians';
    }

    /**
     * Find a technician by database ID.
     */
    public function find(int $technician_id): ?object
    {
        $technician = $this->db->get_row(
            $this->db->prepare(
                "SELECT * FROM {$this->table} WHERE id = %d",
                $technician_id
            )
        );

        return $technician ?: null;
    }

    /**
     * Find a technician linked to a WordPress user.
     */
    public function findByUserId(int $user_id): ?object
    {
        $technician = $this->db->get_row(
            $this->db->prepare(
                "SELECT * FROM {$this->table} WHERE user_id = %d",
                $user_id
            )
        );

        return $technician ?: null;
    }

    /**
     * Find a technician by email address.
     */
    public function findByEmail(string $email): ?object
    {
        $technician = $this->db->get_row(
            $this->db->prepare(
                "SELECT * FROM {$this->table} WHERE email = %s",
                $email
            )
        );

        return $technician ?: null;
    }

    /**
     * Create a technician record.
     *
     * Returns the new technician ID, or false on failure.
     */
    public function create(array $data): int|false
    {
        $now = current_time('mysql', true);

        $inserted = $this->db->insert(
            $this->table,
            [
                'user_id'        => $data['user_id'] ?? null,
                'first_name'     => $data['first_name'],
                'last_name'      => $data['last_name'] ?? '',
                'email'          => $data['email'] ?? null,
                'phone'          => $data['phone'] ?? null,
                'specialization' => $data['specialization'] ?? null,
                'status'         => 'active',
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
            ]
        );

        if ($inserted === false) {
            return false;
        }

        return (int) $this->db->insert_id;
    }

    /**
     * Update an existing technician.
     */
    public function update(int $technician_id, array $data): bool
    {
        $updated = $this->db->update(
            $this->table,
            [
                'user_id'        => $data['user_id'] ?? null,
                'first_name'     => $data['first_name'],
                'last_name'      => $data['last_name'],
                'email'          => $data['email'],
                'phone'          => $data['phone'],
                'specialization' => $data['specialization'],
                'updated_at'     => current_time('mysql', true),
            ],
            [
                'id' => $technician_id,
            ],
            [
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
            ],
            [
                '%d',
            ]
        );

        return $updated !== false;
    }

    /**
     * Update a technician's status.
     */
    public function updateStatus(
        int $technician_id,
        string $status
    ): bool {
        $updated = $this->db->update(
            $this->table,
            [
                'status'     => $status,
                'updated_at' => current_time('mysql', true),
            ],
            [
                'id' => $technician_id,
            ],
            [
                '%s',
                '%s',
            ],
            [
                '%d',
            ]
        );

        return $updated !== false;
    }

    /**
     * Retrieve all technicians.
     */
    public function all(): array
    {
        $technicians = $this->db->get_results(
            "SELECT
                id,
                user_id,
                first_name,
                last_name,
                email,
                phone,
                specialization,
                status,
                created_at
            FROM {$this->table}
            ORDER BY id DESC"
        );

        return $technicians ?: [];
    }

    /**
     * Search technicians.
     */
    public function search(string $search): array
    {
        $like = '%' . $this->db->esc_like($search) . '%';

        $technicians = $this->db->get_results(
            $this->db->prepare(
                "SELECT
                    id,
                    user_id,
                    first_name,
                    last_name,
                    email,
                    phone,
                    specialization,
                    status,
                    created_at
                FROM {$this->table}
                WHERE
                    first_name LIKE %s
                    OR last_name LIKE %s
                    OR email LIKE %s
                    OR phone LIKE %s
                    OR specialization LIKE %s
                ORDER BY id DESC",
                $like,
                $like,
                $like,
                $like,
                $like
            )
        );

        return $technicians ?: [];
    }

    /**
     * Retrieve paginated technicians with search and status filters.
     */
    public function paginate(
        int $page = 1,
        int $per_page = 10,
        string $search = '',
        string $status = ''
    ): array {
        $page = max(1, $page);
        $per_page = max(1, $per_page);

        $offset = ($page - 1) * $per_page;

        $conditions = [];
        $params = [];

        if ($search !== '') {
            $like = '%' . $this->db->esc_like($search) . '%';

            $conditions[] = '(
                first_name LIKE %s
                OR last_name LIKE %s
                OR email LIKE %s
                OR phone LIKE %s
                OR specialization LIKE %s
            )';

            $params = array_merge(
                $params,
                array_fill(0, 5, $like)
            );
        }

        if (in_array($status, ['active', 'inactive'], true)) {
            $conditions[] = 'status = %s';
            $params[] = $status;
        }

        $where = $conditions
            ? 'WHERE ' . implode(' AND ', $conditions)
            : '';

        $sql = "
            SELECT
                id,
                user_id,
                first_name,
                last_name,
                email,
                phone,
                specialization,
                status,
                created_at
            FROM {$this->table}
            {$where}
            ORDER BY id DESC
            LIMIT %d OFFSET %d
        ";

        $params[] = $per_page;
        $params[] = $offset;

        $technicians = $this->db->get_results(
            $this->db->prepare($sql, ...$params)
        );

        return $technicians ?: [];
    }

    /**
     * Count technicians with optional search and status filters.
     */
    public function count(
        string $search = '',
        string $status = ''
    ): int {
        $conditions = [];
        $params = [];

        if ($search !== '') {
            $like = '%' . $this->db->esc_like($search) . '%';

            $conditions[] = '(
                first_name LIKE %s
                OR last_name LIKE %s
                OR email LIKE %s
                OR phone LIKE %s
                OR specialization LIKE %s
            )';

            $params = array_merge(
                $params,
                array_fill(0, 5, $like)
            );
        }

        if (in_array($status, ['active', 'inactive'], true)) {
            $conditions[] = 'status = %s';
            $params[] = $status;
        }

        $where = $conditions
            ? 'WHERE ' . implode(' AND ', $conditions)
            : '';

        $sql = "
            SELECT COUNT(*)
            FROM {$this->table}
            {$where}
        ";

        if (!$params) {
            return (int) $this->db->get_var($sql);
        }

        return (int) $this->db->get_var(
            $this->db->prepare($sql, ...$params)
        );
    }


    /**
     * Retrieve workload statistics for all technicians.
     */
    public function getWorkloadSummary(): array
    {
        $bookings_table = $this->db->prefix . 'bookings';
        $assignments_table = $this->db->prefix . 'booking_assignments';

        $now = current_time('mysql');

        $sql = $this->db->prepare(
            "SELECT
                technicians.id AS technician_id,

                COUNT(DISTINCT CASE
                    WHEN assignments.unassigned_at IS NULL
                    AND bookings.status IN ('assigned', 'in_progress')
                    THEN bookings.id
                END) AS active_assignments,

                COUNT(DISTINCT CASE
                    WHEN assignments.unassigned_at IS NULL
                    AND bookings.status = 'assigned'
                    AND TIMESTAMP(
                        bookings.requested_date,
                        COALESCE(bookings.requested_time, '00:00:00')
                    ) >= %s
                    THEN bookings.id
                END) AS upcoming_bookings,

                COUNT(DISTINCT CASE
                    WHEN assignments.unassigned_at IS NULL
                    AND bookings.status = 'assigned'
                    AND TIMESTAMP(
                        bookings.requested_date,
                        COALESCE(bookings.requested_time, '00:00:00')
                    ) < %s
                    THEN bookings.id
                END) AS overdue_bookings,

                COUNT(DISTINCT CASE
                    WHEN assignments.unassigned_at IS NULL
                    AND bookings.status = 'in_progress'
                    THEN bookings.id
                END) AS in_progress_jobs,

                COUNT(DISTINCT CASE
                    WHEN bookings.status = 'completed'
                    THEN bookings.id
                END) AS completed_jobs

            FROM {$this->table} AS technicians

            LEFT JOIN {$assignments_table} AS assignments
                ON assignments.technician_id = technicians.id

            LEFT JOIN {$bookings_table} AS bookings
                ON bookings.id = assignments.booking_id

            GROUP BY technicians.id",
            $now,
            $now
        );

        return $this->db->get_results($sql) ?: [];
    }

    /**
     * Get technician performance metrics.
     *
     * Date range is based on assignment date.
     */
    public function getPerformanceSummary(
        string $date_from = '',
        string $date_to = ''
    ): array
    {
        $bookings_table = $this->db->prefix . 'bookings';
        $assignments_table = $this->db->prefix . 'booking_assignments';

        $date_conditions = [];

        if ($date_from !== '') {
            $date_conditions[] = $this->db->prepare(
                'assignments.assigned_at >= %s',
                $date_from . ' 00:00:00'
            );
        }

        if ($date_to !== '') {
            $date_conditions[] = $this->db->prepare(
                'assignments.assigned_at < %s',
                date('Y-m-d', strtotime($date_to . ' +1 day')) . ' 00:00:00'
            );
        }

        $date_condition = '';

        if ($date_conditions) {
            $date_condition = 'AND ' . implode(' AND ', $date_conditions);
        }

        $sql = "
            SELECT
                technicians.id AS technician_id,

                COUNT(DISTINCT bookings.id) AS total_assigned_jobs,

                COUNT(DISTINCT CASE
                    WHEN bookings.status = 'completed'
                    AND bookings.completed_at IS NOT NULL
                    AND assignments.assigned_at <= bookings.completed_at
                    AND (
                        assignments.unassigned_at IS NULL
                        OR assignments.unassigned_at >= bookings.completed_at
                    )
                    THEN bookings.id
                END) AS completed_jobs,

                COUNT(DISTINCT CASE
                    WHEN bookings.status = 'cancelled'
                    THEN bookings.id
                END) AS cancelled_jobs,

                COUNT(DISTINCT CASE
                    WHEN bookings.status = 'in_progress'
                    AND assignments.unassigned_at IS NULL
                    THEN bookings.id
                END) AS in_progress_jobs,

                ROUND(
                    100.0 * COUNT(DISTINCT CASE
                        WHEN bookings.status = 'completed'
                        AND bookings.completed_at IS NOT NULL
                        AND assignments.assigned_at <= bookings.completed_at
                        AND (
                            assignments.unassigned_at IS NULL
                            OR assignments.unassigned_at >= bookings.completed_at
                        )
                        THEN bookings.id
                    END) / NULLIF(COUNT(DISTINCT bookings.id), 0),
                    2
                ) AS completion_rate,

                ROUND(
                    AVG(
                        CASE
                            WHEN bookings.status = 'completed'
                            AND bookings.completed_at IS NOT NULL
                            AND assignments.assigned_at <= bookings.completed_at
                            AND (
                                assignments.unassigned_at IS NULL
                                OR assignments.unassigned_at >= bookings.completed_at
                            )
                            THEN TIMESTAMPDIFF(
                                MINUTE,
                                assignments.assigned_at,
                                bookings.completed_at
                            )
                        END
                    ),
                    2
                ) AS average_completion_minutes

            FROM {$this->table} AS technicians

            LEFT JOIN {$assignments_table} AS assignments
                ON assignments.technician_id = technicians.id
                {$date_condition}

            LEFT JOIN {$bookings_table} AS bookings
                ON bookings.id = assignments.booking_id

            GROUP BY technicians.id
            ORDER BY completion_rate DESC
        ";

        return $this->db->get_results($sql) ?: [];
    }

}
