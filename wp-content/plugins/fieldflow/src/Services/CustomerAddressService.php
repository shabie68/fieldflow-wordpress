<?php

namespace FieldFlow\Services;

defined('ABSPATH') || exit;

use FieldFlow\Repositories\CustomerAddressRepository;
use FieldFlow\Repositories\CustomerRepository;

final class CustomerAddressService
{
    public function __construct(
        private CustomerAddressRepository $addresses,
        private CustomerRepository $customers
    ) {
    }

    /**
     * Create a customer address.
     */

	public function create(array $data): int|\WP_Error
	{
	    $customer_id = (int) ($data['customer_id'] ?? 0);

	    if (!$this->customers->find($customer_id)) {
	        return new \WP_Error(
	            'customer_not_found',
	            'Customer not found.'
	        );
	    }

	    $address = $this->validateAddress($data);

	    if (is_wp_error($address)) {
	        return $address;
	    }

	    global $wpdb;

	    if ($wpdb->query('START TRANSACTION') === false) {
	        return new \WP_Error(
	            'transaction_failed',
	            'Could not start the database transaction.'
	        );
	    }

	    $existing_addresses = $this->addresses->findByCustomerId($customer_id);

	    $is_default = empty($existing_addresses)
	        || !empty($data['is_default']);

	    if ($is_default) {
	        $cleared = $this->addresses->clearDefaultForCustomer($customer_id);

	        if ($cleared === false) {
	            $wpdb->query('ROLLBACK');

	            return new \WP_Error(
	                'address_update_failed',
	                'Could not update the existing default address.'
	            );
	        }
	    }

	    $address_id = $this->addresses->create([
	        ...$address,
	        'customer_id' => $customer_id,
	        'is_default' => $is_default ? 1 : 0,
	    ]);

	    if ($address_id === false) {
	        $wpdb->query('ROLLBACK');

	        return new \WP_Error(
	            'address_creation_failed',
	            'Could not create the address.'
	        );
	    }

	    if ($wpdb->query('COMMIT') === false) {
	        $wpdb->query('ROLLBACK');

	        return new \WP_Error(
	            'transaction_commit_failed',
	            'Could not save the address.'
	        );
	    }

	    return $address_id;
	}


    /**
     * Retrieve an address.
     */
    public function find(int $address_id): ?object
    {
        return $this->addresses->find($address_id);
    }

    /**
     * Retrieve all addresses belonging to a customer.
     */
    public function findByCustomerId(int $customer_id): array|\WP_Error
    {
        if (!$this->customers->find($customer_id)) {
            return new \WP_Error(
                'invalid_customer',
                'The selected customer does not exist.'
            );
        }

        return $this->addresses->findByCustomerId($customer_id);
    }

    /**
     * Update an existing address.
     */
    public function update(
        int $customer_id,
        int $address_id,
        array $data
    ): true|\WP_Error {
        if (!$this->customers->find($customer_id)) {
            return new \WP_Error(
                'invalid_customer',
                'The selected customer does not exist.'
            );
        }

        $existing_address = $this->addresses->find($address_id);

        if (
            !$existing_address ||
            (int) $existing_address->customer_id !== $customer_id
        ) {
            return new \WP_Error(
                'address_not_found',
                'The address does not belong to this customer.'
            );
        }

        $address = $this->validateAddress($data);

        if (is_wp_error($address)) {
            return $address;
        }

        $updated = $this->addresses->update(
            $address_id,
            $address
        );

        if ($updated === false) {
            return new \WP_Error(
                'address_update_failed',
                'Unable to update the customer address.'
            );
        }

        return true;
    }

    /**
     * Set an address as the customer's default address.
     */

	public function setDefault(int $customer_id, int $address_id): true|\WP_Error
	{
	    if (!$this->customers->find($customer_id)) {
	        return new \WP_Error(
	            'customer_not_found',
	            'Customer not found.'
	        );
	    }

	    $address = $this->addresses->find($address_id);

	    if (!$address || (int) $address->customer_id !== $customer_id) {
	        return new \WP_Error(
	            'address_not_found',
	            'Address not found for this customer.'
	        );
	    }

	    global $wpdb;

	    if ($wpdb->query('START TRANSACTION') === false) {
	        return new \WP_Error(
	            'transaction_failed',
	            'Could not start the database transaction.'
	        );
	    }

	    $updated = $this->addresses->setDefaultForCustomer(
	        $customer_id,
	        $address_id
	    );

	    if ($updated === false) {
	        $wpdb->query('ROLLBACK');

	        return new \WP_Error(
	            'address_update_failed',
	            'Could not update the default address.'
	        );
	    }

	    if ($wpdb->query('COMMIT') === false) {
	        $wpdb->query('ROLLBACK');

	        return new \WP_Error(
	            'transaction_commit_failed',
	            'Could not save the default address.'
	        );
	    }

	    return true;
	}


    /**
     * Delete an address.
     */

	public function delete(int $customer_id, int $address_id): true|\WP_Error
	{
	    if (!$this->customers->find($customer_id)) {
	        return new \WP_Error(
	            'customer_not_found',
	            'Customer not found.'
	        );
	    }

	    $address = $this->addresses->find($address_id);

	    if (!$address || (int) $address->customer_id !== $customer_id) {
	        return new \WP_Error(
	            'address_not_found',
	            'Address not found for this customer.'
	        );
	    }

	    global $wpdb;

	    if ($wpdb->query('START TRANSACTION') === false) {
	        return new \WP_Error(
	            'transaction_failed',
	            'Could not start the database transaction.'
	        );
	    }

	    $deleted = $this->addresses->delete($address_id);

	    if ($deleted === false || $deleted === 0) {
	        $wpdb->query('ROLLBACK');

	        return new \WP_Error(
	            'address_deletion_failed',
	            'Could not delete the address.'
	        );
	    }

	    if ((int) $address->is_default === 1) {
	        $remaining_addresses = $this->addresses->findByCustomerId($customer_id);

	        if (!empty($remaining_addresses)) {
	            $new_default_id = (int) $remaining_addresses[0]->id;

	            $updated = $this->addresses->setDefaultForCustomer(
	                $customer_id,
	                $new_default_id
	            );

	            if ($updated === false) {
	                $wpdb->query('ROLLBACK');

	                return new \WP_Error(
	                    'default_address_update_failed',
	                    'Could not assign a new default address.'
	                );
	            }
	        }
	    }

	    if ($wpdb->query('COMMIT') === false) {
	        $wpdb->query('ROLLBACK');

	        return new \WP_Error(
	            'transaction_commit_failed',
	            'Could not complete the address deletion.'
	        );
	    }

	    return true;
	}


    /**
     * Sanitize and validate address data.
     */
    private function validateAddress(array $data): array|\WP_Error
    {
        $address = [
            'label' => sanitize_text_field(
                $data['label'] ?? 'Home'
            ),
            'address_line_1' => sanitize_text_field(
                $data['address_line_1'] ?? ''
            ),
            'address_line_2' => sanitize_text_field(
                $data['address_line_2'] ?? ''
            ),
            'city' => sanitize_text_field(
                $data['city'] ?? ''
            ),
            'state' => sanitize_text_field(
                $data['state'] ?? ''
            ),
            'postal_code' => sanitize_text_field(
                $data['postal_code'] ?? ''
            ),
            'country_code' => strtoupper(
                sanitize_text_field(
                    $data['country_code'] ?? ''
                )
            ),
        ];

        $required_fields = [
            'label',
            'address_line_1',
            'city',
            'country_code',
        ];

        foreach ($required_fields as $field) {
            if ($address[$field] === '') {
                return new \WP_Error(
                    'missing_' . $field,
                    ucfirst(str_replace('_', ' ', $field))
                        . ' is required.'
                );
            }
        }

        if (!preg_match('/^[A-Z]{2}$/', $address['country_code'])) {
            return new \WP_Error(
                'invalid_country_code',
                'Country code must contain two letters.'
            );
        }

        $maximum_lengths = [
            'label' => 50,
            'address_line_1' => 190,
            'address_line_2' => 190,
            'city' => 100,
            'state' => 100,
            'postal_code' => 20,
        ];

        foreach ($maximum_lengths as $field => $maximum) {
            if (strlen($address[$field]) > $maximum) {
                return new \WP_Error(
                    'field_too_long',
                    ucfirst(str_replace('_', ' ', $field))
                        . " cannot exceed {$maximum} characters."
                );
            }
        }

        // Convert empty optional values to NULL for the database.
        foreach (['address_line_2', 'state', 'postal_code'] as $field) {
            if ($address[$field] === '') {
                $address[$field] = null;
            }
        }

        return $address;
    }
}
