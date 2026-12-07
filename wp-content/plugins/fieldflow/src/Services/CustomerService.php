<?php

namespace FieldFlow\Services;

defined('ABSPATH') || exit;

use FieldFlow\Repositories\CustomerRepository;

final class CustomerService
{
    public function __construct(
        private CustomerRepository $customers
    ) {
    }

    /**
     * Register a customer.
     *
     * Returns the customer ID or WP_Error on failure.
     */
    public function create(array $data): int|\WP_Error
    {
        $customer_type = sanitize_key(
            $data['customer_type'] ?? 'individual'
        );

        $first_name = sanitize_text_field(
            $data['first_name'] ?? ''
        );

        $last_name = sanitize_text_field(
            $data['last_name'] ?? ''
        );

        $company_name = sanitize_text_field(
            $data['company_name'] ?? ''
        );

        $raw_email = trim((string) ($data['email'] ?? ''));
        $email = sanitize_email($raw_email);

        $raw_phone = trim((string) ($data['phone'] ?? ''));
        $phone = sanitize_text_field($raw_phone);

        // Validate customer type.
        if (!in_array($customer_type, ['individual', 'business'], true)) {
            return new \WP_Error(
                'invalid_customer_type',
                'Customer type must be individual or business.'
            );
        }

        // Validate first name.
        if ($first_name === '') {
            return new \WP_Error(
                'missing_first_name',
                'First name is required.'
            );
        }

        // Validate company name for business customers.
        if ($customer_type === 'business' && $company_name === '') {
            return new \WP_Error(
                'missing_company_name',
                'Company name is required for business customers.'
            );
        }

        // Validate email only when supplied.
        if ($raw_email !== '' && !is_email($email)) {
            return new \WP_Error(
                'invalid_email',
                'Please provide a valid email address.'
            );
        }

        if (strlen($email) > 190) {
            return new \WP_Error(
                'email_too_long',
                'Email address cannot exceed 190 characters.'
            );
        }

        // Validate phone only when supplied.
        if ($raw_phone !== '' && $phone === '') {
            return new \WP_Error(
                'invalid_phone',
                'Please provide a valid phone number.'
            );
        }

        if (strlen($phone) > 30) {
            return new \WP_Error(
                'phone_too_long',
                'Phone number cannot exceed 30 characters.'
            );
        }

        // Require at least one contact method.
        if ($email === '' && $phone === '') {
            return new \WP_Error(
                'missing_contact_method',
                'Provide at least an email address or phone number.'
            );
        }

        // Validate an existing WordPress account.
        $user_id = isset($data['user_id'])
            ? absint($data['user_id'])
            : 0;

        if ($user_id > 0) {
            if (!get_user_by('id', $user_id)) {
                return new \WP_Error(
                    'invalid_user',
                    'The selected WordPress user does not exist.'
                );
            }

            if ($this->customers->findByUserId($user_id)) {
                return new \WP_Error(
                    'user_already_linked',
                    'This WordPress account is already linked to a customer.'
                );
            }
        }

        // Persist the customer.
        $customer_id = $this->customers->create([
            'user_id' => $user_id ?: null,
            'customer_type' => $customer_type,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'company_name' => $company_name !== ''
                ? $company_name
                : null,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
        ]);

        if ($customer_id === false) {
            return new \WP_Error(
                'customer_creation_failed',
                'Unable to create the customer record.'
            );
        }

        return $customer_id;
    }


    /**
     * Update an existing customer.
     *
     * Returns true on success or WP_Error on failure.
     */
    public function update(int $customer_id, array $data): true|\WP_Error
    {
        // Ensure the customer exists.
        $customer = $this->customers->find($customer_id);

        if (!$customer) {
            return new \WP_Error(
                'customer_not_found',
                'Customer not found.'
            );
        }

        $customer_type = sanitize_key(
            $data['customer_type'] ?? ''
        );

        $first_name = sanitize_text_field(
            $data['first_name'] ?? ''
        );

        $last_name = sanitize_text_field(
            $data['last_name'] ?? ''
        );

        $company_name = sanitize_text_field(
            $data['company_name'] ?? ''
        );

        $raw_email = trim((string) ($data['email'] ?? ''));
        $email = sanitize_email($raw_email);

        $raw_phone = trim((string) ($data['phone'] ?? ''));
        $phone = sanitize_text_field($raw_phone);

        // Validate customer type.
        if (!in_array($customer_type, ['individual', 'business'], true)) {
            return new \WP_Error(
                'invalid_customer_type',
                'Customer type must be individual or business.'
            );
        }

        // Validate first name.
        if ($first_name === '') {
            return new \WP_Error(
                'missing_first_name',
                'First name is required.'
            );
        }

        // Validate company name for business customers.
        if ($customer_type === 'business' && $company_name === '') {
            return new \WP_Error(
                'missing_company_name',
                'Company name is required for business customers.'
            );
        }

        // Validate email.
        if ($raw_email !== '' && !is_email($email)) {
            return new \WP_Error(
                'invalid_email',
                'Please provide a valid email address.'
            );
        }

        if (strlen($email) > 190) {
            return new \WP_Error(
                'email_too_long',
                'Email address cannot exceed 190 characters.'
            );
        }

        // Validate phone.
        if ($raw_phone !== '' && $phone === '') {
            return new \WP_Error(
                'invalid_phone',
                'Please provide a valid phone number.'
            );
        }

        if (strlen($phone) > 30) {
            return new \WP_Error(
                'phone_too_long',
                'Phone number cannot exceed 30 characters.'
            );
        }

        // Require at least one contact method.
        if ($email === '' && $phone === '') {
            return new \WP_Error(
                'missing_contact_method',
                'Provide at least an email address or phone number.'
            );
        }

        // Persist changes.
        $updated = $this->customers->update(
            $customer_id,
            [
                'customer_type' => $customer_type,
                'first_name'    => $first_name,
                'last_name'     => $last_name,
                'company_name'  => $company_name !== ''
                    ? $company_name
                    : null,
                'email'         => $email !== '' ? $email : null,
                'phone'         => $phone !== '' ? $phone : null,
            ]
        );

        if (!$updated) {
            return new \WP_Error(
                'customer_update_failed',
                'Unable to update the customer record.'
            );
        }

        return true;
    }


    /**
     * Activate or deactivate a customer.
     *
     * Returns true on success or WP_Error on failure.
     */
    public function updateStatus(int $customer_id, string $status): true|\WP_Error
    {
        // Ensure the customer exists.
        $customer = $this->customers->find($customer_id);

        if (!$customer) {
            return new \WP_Error(
                'customer_not_found',
                'Customer not found.'
            );
        }

        // Validate status.
        if (!in_array($status, ['active', 'inactive'], true)) {
            return new \WP_Error(
                'invalid_customer_status',
                'Customer status must be active or inactive.'
            );
        }

        // Avoid unnecessary database updates.
        if ($customer->status === $status) {
            return true;
        }

        $updated = $this->customers->updateStatus(
            $customer_id,
            $status
        );

        if (!$updated) {
            return new \WP_Error(
                'customer_status_update_failed',
                'Unable to update customer status.'
            );
        }

        return true;
    }


}
