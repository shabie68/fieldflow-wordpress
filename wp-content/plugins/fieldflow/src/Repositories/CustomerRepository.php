<?php

namespace FieldFlow\Repositories;

defined('ABSPATH') || exit;

final class CustomerRepository
{
    private \wpdb $db;

    private string $table;

    public function __construct()
    {
        global $wpdb;

        $this->db = $wpdb;
        $this->table = $wpdb->prefix . 'customers';
    }

    /**
     * Find a customer by its database ID.
     */
    public function find(int $customer_id): ?object
    {
        $customer = $this->db->get_row(
            $this->db->prepare(
                "SELECT * FROM {$this->table} WHERE id = %d",
                $customer_id
            )
        );

        return $customer ?: null;
    }

    /**
     * Find a customer linked to a WordPress user.
     */
    public function findByUserId(int $user_id): ?object
    {
        $customer = $this->db->get_row(
            $this->db->prepare(
                "SELECT * FROM {$this->table} WHERE user_id = %d",
                $user_id
            )
        );

        return $customer ?: null;
    }

    /**
     * Find a customer by email address.
     */
    public function findByEmail(string $email): ?object
    {
        $customer = $this->db->get_row(
            $this->db->prepare(
                "SELECT * FROM {$this->table} WHERE email = %s LIMIT 1",
                $email
            )
        );

        return $customer ?: null;
    }

    /**
     * Create a customer record.
     *
     * Returns the new customer ID, or false on failure.
     */

    /**
     * Create a customer record.
     *
     * Returns the new customer ID, or false on failure.
     */
    public function create(array $data): int|false
    {
        $now = current_time('mysql', true);
        $user_id = isset($data['user_id']) && (int) $data['user_id'] > 0
            ? (int) $data['user_id']
            : null;

        $insert_data = [
            'user_id'       => $user_id,
            'customer_type' => $data['customer_type'] ?? 'individual',
            'first_name'    => $data['first_name'],
            'last_name'     => $data['last_name'] ?? '',
            'company_name'  => $data['company_name'] ?? null,
            'email'         => $data['email'] ?? null,
            'phone'         => $data['phone'] ?? null,
            'status'        => 'active',
            'created_at'    => $now,
            'updated_at'    => $now,
        ];

        $formats = [
            $user_id === null ? null : '%d',
            '%s',
            '%s',
            '%s',
            '%s',
            '%s',
            '%s',
            '%s',
            '%s',
            '%s',
        ];

        $inserted = $this->db->insert(
            $this->table,
            $insert_data,
            $formats
        );

        if ($inserted === false) {
            return false;
        }

        return (int) $this->db->insert_id;
    }


    /**
     * Delete a customer record.
     *
     * Used to clean up incomplete guest registrations.
     */
    public function delete(int $customer_id): int|false
    {
        return $this->db->delete(
            $this->table,
            ['id' => $customer_id],
            ['%d']
        );
    }


    /**
     * Update an existing customer record.
     *
     * Returns true on success, or false on failure.
     */
    public function update(int $customer_id, array $data): bool
    {
        $data['updated_at'] = current_time('mysql', true);

        $updated = $this->db->update(
            $this->table,
            [
                'customer_type' => $data['customer_type'],
                'first_name'    => $data['first_name'],
                'last_name'     => $data['last_name'],
                'company_name'  => $data['company_name'],
                'email'         => $data['email'],
                'phone'         => $data['phone'],
                'updated_at'    => $data['updated_at'],
            ],
            [
                'id' => $customer_id,
            ],
            [
                '%s',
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
     * Update a customer's status.
     *
     * Returns true on success, or false on database failure.
     */
    public function updateStatus(int $customer_id, string $status): bool
    {
        $updated = $this->db->update(
            $this->table,
            [
                'status' => $status,
                'updated_at' => current_time('mysql', true),
            ],
            [
                'id' => $customer_id,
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



	public function all(): array
	{
	    $customers = $this->db->get_results(
	        "SELECT
	            id,
	            customer_type,
	            first_name,
	            last_name,
	            company_name,
	            email,
	            phone,
	            status,
	            created_at
	        FROM {$this->table}
	        ORDER BY id DESC"
	    );

	    return $customers ?: [];
	}


    public function search(string $search): array
    {
        $search = '%' . $this->db->esc_like($search) . '%';

        $customers = $this->db->get_results(
            $this->db->prepare(
                "SELECT
                    id,
                    customer_type,
                    first_name,
                    last_name,
                    company_name,
                    email,
                    phone,
                    status,
                    created_at
                FROM {$this->table}
                WHERE
                    first_name LIKE %s
                    OR last_name LIKE %s
                    OR company_name LIKE %s
                    OR email LIKE %s
                    OR phone LIKE %s
                ORDER BY id DESC",
                $search,
                $search,
                $search,
                $search,
                $search
            )
        );

        return $customers ?: [];
    }


    public function paginate(
        int $page = 1,
        int $per_page = 10,
        string $search = ''
    ): array {
        $page = max(1, $page);
        $per_page = max(1, $per_page);

        $offset = ($page - 1) * $per_page;

        $where = '';
        $params = [];

        if ($search !== '') {
            $like = '%' . $this->db->esc_like($search) . '%';

            $where = "
                WHERE first_name LIKE %s
                OR last_name LIKE %s
                OR company_name LIKE %s
                OR email LIKE %s
                OR phone LIKE %s
            ";

            $params = array_fill(0, 5, $like);
        }

        $sql = "
            SELECT
                id,
                customer_type,
                first_name,
                last_name,
                company_name,
                email,
                phone,
                status,
                created_at
            FROM {$this->table}
            {$where}
            ORDER BY id DESC
            LIMIT %d OFFSET %d
        ";

        $params[] = $per_page;
        $params[] = $offset;

        $customers = $this->db->get_results(
            $this->db->prepare($sql, ...$params)
        );

        return $customers ?: [];
    }


    public function count(string $search = ''): int
    {
        if ($search === '') {
            return (int) $this->db->get_var(
                "SELECT COUNT(*) FROM {$this->table}"
            );
        }

        $like = '%' . $this->db->esc_like($search) . '%';

        return (int) $this->db->get_var(
            $this->db->prepare(
                "SELECT COUNT(*)
                FROM {$this->table}
                WHERE
                    first_name LIKE %s
                    OR last_name LIKE %s
                    OR company_name LIKE %s
                    OR email LIKE %s
                    OR phone LIKE %s",
                $like,
                $like,
                $like,
                $like,
                $like
            )
        );
    }




}
