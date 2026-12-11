<?php

namespace FieldFlow\Services;

defined('ABSPATH') || exit;

use FieldFlow\Repositories\TechnicianRepository;

final class TechnicianService
{
    public function __construct(
        private TechnicianRepository $technicians
    ) {
    }

    /**
     * Validate and normalize technician data.
     */
    private function validateData(
        array $data,
        ?int $technician_id = null
    ): array|\WP_Error {
        $first_name = sanitize_text_field(
            $data['first_name'] ?? ''
        );

        $last_name = sanitize_text_field(
            $data['last_name'] ?? ''
        );

        $raw_email = trim((string) ($data['email'] ?? ''));
        $email = sanitize_email($raw_email);

        $raw_phone = trim((string) ($data['phone'] ?? ''));
        $phone = sanitize_text_field($raw_phone);

        $specialization = sanitize_textarea_field(
            $data['specialization'] ?? ''
        );

        // Validate first name.
        if ($first_name === '') {
            return new \WP_Error(
                'missing_technician_first_name',
                'Technician first name is required.'
            );
        }

        if (strlen($first_name) > 100) {
            return new \WP_Error(
                'technician_first_name_too_long',
                'First name cannot exceed 100 characters.'
            );
        }

        // Validate last name.
        if (strlen($last_name) > 100) {
            return new \WP_Error(
                'technician_last_name_too_long',
                'Last name cannot exceed 100 characters.'
            );
        }

        // Validate email when supplied.
        if ($raw_email !== '' && !is_email($email)) {
            return new \WP_Error(
                'invalid_technician_email',
                'Please provide a valid email address.'
            );
        }

        if (strlen($email) > 190) {
            return new \WP_Error(
                'technician_email_too_long',
                'Email address cannot exceed 190 characters.'
            );
        }

        // Validate phone when supplied.
        if ($raw_phone !== '' && $phone === '') {
            return new \WP_Error(
                'invalid_technician_phone',
                'Please provide a valid phone number.'
            );
        }

        if (strlen($phone) > 30) {
            return new \WP_Error(
                'technician_phone_too_long',
                'Phone number cannot exceed 30 characters.'
            );
        }

        // Require at least one contact method.
        if ($email === '' && $phone === '') {
            return new \WP_Error(
                'missing_technician_contact',
                'Provide at least an email address or phone number.'
            );
        }

        // Prevent duplicate email addresses.
        if ($email !== '') {
            $existing = $this->technicians->findByEmail($email);

            if (
                $existing &&
                (int) $existing->id !== $technician_id
            ) {
                return new \WP_Error(
                    'duplicate_technician_email',
                    'A technician with this email address already exists.'
                );
            }
        }

        // Validate optional WordPress account.
        $user_id = isset($data['user_id'])
            ? absint($data['user_id'])
            : 0;

        if ($user_id > 0) {
            if (!get_user_by('id', $user_id)) {
                return new \WP_Error(
                    'invalid_technician_user',
                    'The selected WordPress user does not exist.'
                );
            }

            $linked = $this->technicians->findByUserId($user_id);

            if (
                $linked &&
                (int) $linked->id !== $technician_id
            ) {
                return new \WP_Error(
                    'technician_user_already_linked',
                    'This WordPress account is already linked to another technician.'
                );
            }
        }

        return [
            'user_id' => $user_id ?: null,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
            'specialization' => $specialization !== ''
                ? $specialization
                : null,
        ];
    }

    /**
     * Create a technician.
     */
    public function create(array $data): int|\WP_Error
    {
        $validated = $this->validateData($data);

        if (is_wp_error($validated)) {
            return $validated;
        }

        $technician_id = $this->technicians->create($validated);

        if ($technician_id === false) {
            return new \WP_Error(
                'technician_creation_failed',
                'Unable to create the technician record.'
            );
        }

        return $technician_id;
    }

    /**
     * Update an existing technician.
     */
    public function update(
        int $technician_id,
        array $data
    ): true|\WP_Error {
        $technician = $this->technicians->find($technician_id);

        if (!$technician) {
            return new \WP_Error(
                'technician_not_found',
                'Technician not found.'
            );
        }

        $validated = $this->validateData(
            $data,
            $technician_id
        );

        if (is_wp_error($validated)) {
            return $validated;
        }

        $updated = $this->technicians->update(
            $technician_id,
            $validated
        );

        if (!$updated) {
            return new \WP_Error(
                'technician_update_failed',
                'Unable to update the technician record.'
            );
        }

        return true;
    }

    /**
     * Activate or deactivate a technician.
     */
    public function updateStatus(
        int $technician_id,
        string $status
    ): true|\WP_Error {
        $technician = $this->technicians->find($technician_id);

        if (!$technician) {
            return new \WP_Error(
                'technician_not_found',
                'Technician not found.'
            );
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            return new \WP_Error(
                'invalid_technician_status',
                'Technician status must be active or inactive.'
            );
        }

        if ($technician->status === $status) {
            return true;
        }

        $updated = $this->technicians->updateStatus(
            $technician_id,
            $status
        );

        if (!$updated) {
            return new \WP_Error(
                'technician_status_update_failed',
                'Unable to update technician status.'
            );
        }

        return true;
    }
}
