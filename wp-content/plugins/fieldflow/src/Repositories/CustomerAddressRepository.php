<?php

namespace FieldFlow\Repositories;

defined('ABSPATH') || exit;

final class CustomerAddressRepository
{
    private \wpdb $db;

    private string $table;

    public function __construct()
    {
        global $wpdb;

        $this->db = $wpdb;
        $this->table = $wpdb->prefix . 'customer_addresses';
    }

	public function find(int $address_id): ?object
	{
	    $address = $this->db->get_row(
	        $this->db->prepare(
	            "SELECT * FROM {$this->table} WHERE id = %d",
	            $address_id
	        )
	    );

	    return $address ?: null;
	}


	public function findByCustomerId(int $customer_id): array
	{
	    return $this->db->get_results(
	        $this->db->prepare(
	            "SELECT * FROM {$this->table}
	            WHERE customer_id = %d
	            ORDER BY is_default DESC, id DESC",
	            $customer_id
	        )
	    ) ?: [];
	}


	public function create(array $data): int|false
	{
	    $now = current_time('mysql', true);

	    $inserted = $this->db->insert(
	        $this->table,
	        [
	            'customer_id' => $data['customer_id'],
	            'label' => $data['label'] ?? 'Home',
	            'address_line_1' => $data['address_line_1'],
	            'address_line_2' => $data['address_line_2'] ?? null,
	            'city' => $data['city'],
	            'state' => $data['state'] ?? null,
	            'postal_code' => $data['postal_code'] ?? null,
	            'country_code' => $data['country_code'],
	            'is_default' => $data['is_default'] ?? 0,
	            'created_at' => $now,
	            'updated_at' => $now,
	        ],
	        [
	            '%d', '%s', '%s', '%s', '%s',
	            '%s', '%s', '%s', '%d', '%s', '%s',
	        ]
	    );

	    if ($inserted === false) {
	        return false;
	    }

	    return (int) $this->db->insert_id;
	}

	public function update(int $address_id, array $data): int|false
	{
	    $now = current_time('mysql', true);

	    return $this->db->update(
	        $this->table,
	        [
	            'label' => $data['label'],
	            'address_line_1' => $data['address_line_1'],
	            'address_line_2' => $data['address_line_2'] ?? null,
	            'city' => $data['city'],
	            'state' => $data['state'] ?? null,
	            'postal_code' => $data['postal_code'] ?? null,
	            'country_code' => $data['country_code'],
	            'updated_at' => $now
	        ],
	        ['id' => $address_id],
	        [
	            '%s', '%s', '%s', '%s',
	            '%s', '%s', '%s', '%s',
	        ],
	        ['%d']
	    );
	}

	public function delete(int $address_id): int|false
	{
	    return $this->db->delete(
	        $this->table,
	        ['id' => $address_id],
	        ['%d']
	    );
	}

	public function clearDefaultForCustomer(int $customer_id): int|false
	{
	    return $this->db->update(
	        $this->table,
	        [
	            'is_default' => 0,
	            'updated_at' => current_time('mysql', true),
	        ],
	        [
	            'customer_id' => $customer_id,
	            'is_default' => 1,
	        ],
	        ['%d', '%s'],
	        ['%d', '%d']
	    );
	}

	public function setDefaultForCustomer(
	    int $customer_id,
	    int $address_id
	): bool {
	    $cleared = $this->clearDefaultForCustomer($customer_id);

	    if ($cleared === false) {
	        return false;
	    }

	    $updated = $this->db->update(
	        $this->table,
	        [
	            'is_default' => 1,
	            'updated_at' => current_time('mysql', true),
	        ],
	        [
	            'id' => $address_id,
	            'customer_id' => $customer_id,
	        ],
	        ['%d', '%s'],
	        ['%d', '%d']
	    );

	    return $updated !== false;
	}


}
