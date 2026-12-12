<?php

namespace FieldFlow\Repositories;

defined('ABSPATH') || exit;

final class ServiceRepository
{
    private \wpdb $db;

    private string $table;

    public function __construct()
    {
        global $wpdb;

        $this->db = $wpdb;
        $this->table = $wpdb->prefix . 'services';
    }

    /**
     * Find a service by its database ID.
     */
    public function find(int $service_id): ?object
    {
        $service = $this->db->get_row(
            $this->db->prepare(
                "SELECT * FROM {$this->table} WHERE id = %d",
                $service_id
            )
        );

        return $service ?: null;
    }

    /**
     * Find a service by its slug.
     */
    public function findBySlug(string $slug): ?object
    {
        $service = $this->db->get_row(
            $this->db->prepare(
                "SELECT * FROM {$this->table} WHERE slug = %s",
                $slug
            )
        );

        return $service ?: null;
    }

    /**
     * Create a service record.
     *
     * Returns the new service ID, or false on failure.
     */
    public function create(array $data): int|false
    {
        $now = current_time('mysql', true);

        $inserted = $this->db->insert(
            $this->table,
            [
                'name'               => $data['name'],
                'slug'               => $data['slug'],
                'description'        => $data['description'] ?? null,
                'category'           => $data['category'],
                'base_price'         => $data['base_price'],
                'estimated_duration' => $data['estimated_duration'],
                'status'             => 'active',
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%d',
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
     * Update an existing service.
     *
     * Returns true on success, or false on database failure.
     */
    public function update(int $service_id, array $data): bool
    {
        $updated = $this->db->update(
            $this->table,
            [
                'name'               => $data['name'],
                'slug'               => $data['slug'],
                'description'        => $data['description'] ?? null,
                'category'           => $data['category'],
                'base_price'         => $data['base_price'],
                'estimated_duration' => $data['estimated_duration'],
                'updated_at'         => current_time('mysql', true),
            ],
            [
                'id' => $service_id,
            ],
            [
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%d',
                '%s',
            ],
            [
                '%d',
            ]
        );

        return $updated !== false;
    }

    /**
     * Update a service's status.
     */
    public function updateStatus(int $service_id, string $status): bool
    {
        $updated = $this->db->update(
            $this->table,
            [
                'status'     => $status,
                'updated_at' => current_time('mysql', true),
            ],
            [
                'id' => $service_id,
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
     * Retrieve all services.
     */
    public function all(): array
    {
        $services = $this->db->get_results(
            "SELECT
                id,
                name,
                slug,
                category,
                base_price,
                estimated_duration,
                status,
                created_at
            FROM {$this->table}
            ORDER BY id DESC"
        );

        return $services ?: [];
    }

    /**
     * Search services by name, category or description.
     */
    public function search(string $search): array
    {
        $like = '%' . $this->db->esc_like($search) . '%';

        $services = $this->db->get_results(
            $this->db->prepare(
                "SELECT
                    id,
                    name,
                    slug,
                    category,
                    base_price,
                    estimated_duration,
                    status,
                    created_at
                FROM {$this->table}
                WHERE
                    name LIKE %s
                    OR category LIKE %s
                    OR description LIKE %s
                ORDER BY id DESC",
                $like,
                $like,
                $like
            )
        );

        return $services ?: [];
    }

    /**
     * Retrieve paginated services with optional search and status filters.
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
                name LIKE %s
                OR category LIKE %s
                OR description LIKE %s
            )';

            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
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
                name,
                slug,
                category,
                base_price,
                estimated_duration,
                status,
                created_at
            FROM {$this->table}
            {$where}
            ORDER BY id DESC
            LIMIT %d OFFSET %d
        ";

        $params[] = $per_page;
        $params[] = $offset;

        $services = $this->db->get_results(
            $this->db->prepare($sql, ...$params)
        );

        return $services ?: [];
    }

    /**
     * Count services, optionally filtered by search and status.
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
                name LIKE %s
                OR category LIKE %s
                OR description LIKE %s
            )';

            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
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
     * Retrieve all active services for the public frontend.
     */
    public function getActiveServices(): array
    {
        $services = $this->db->get_results(
            "SELECT
                id,
                name,
                slug,
                description,
                category,
                base_price,
                estimated_duration
            FROM {$this->table}
            WHERE status = 'active'
            ORDER BY category ASC, name ASC"
        );

        return $services ?: [];
    }
}
