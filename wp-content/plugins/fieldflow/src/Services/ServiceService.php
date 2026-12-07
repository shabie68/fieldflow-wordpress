<?php

namespace FieldFlow\Services;

defined('ABSPATH') || exit;

use FieldFlow\Repositories\ServiceRepository;

final class ServiceService
{
    public function __construct(
        private ServiceRepository $services
    ) {
    }


    /**
     * Validate and normalize a price for DECIMAL(10,2).
     *
     * Maximum supported value: 99,999,999.99
     */
    private function normalizePrice(mixed $price): string|\WP_Error
    {
        if (!is_string($price) && !is_int($price) && !is_float($price)) {
            return new \WP_Error(
                'invalid_service_price',
                'Please provide a valid non-negative price with up to two decimal places.'
            );
        }

        if (is_float($price) && !is_finite($price)) {
            return new \WP_Error(
                'invalid_service_price',
                'Please provide a valid non-negative price with up to two decimal places.'
            );
        }

        $price = trim((string) $price);

        if (preg_match('/^\d+(?:\.\d{1,2})?$/', $price) !== 1) {
            return new \WP_Error(
                'invalid_service_price',
                'Please provide a valid non-negative price with up to two decimal places.'
            );
        }

        $parts = explode('.', $price, 2);

        $whole = ltrim($parts[0], '0');
        $whole = $whole === '' ? '0' : $whole;

        $fraction = $parts[1] ?? '';
        $fraction = str_pad($fraction, 2, '0');

        if (strlen($whole) > 8) {
            return new \WP_Error(
                'invalid_service_price',
                'Price cannot exceed 99,999,999.99.'
            );
        }

        return $whole . '.' . $fraction;
    }


    /**
     * Create a service.
     *
     * Returns the service ID or WP_Error on failure.
     */
    public function create(array $data): int|\WP_Error
    {
        $name = sanitize_text_field($data['name'] ?? '');
        $description = sanitize_textarea_field(
            $data['description'] ?? ''
        );
        $category = sanitize_text_field($data['category'] ?? '');

        $base_price = $data['base_price'] ?? '';
        $duration = $data['estimated_duration'] ?? '';

        // Validate service name.
        if ($name === '') {
            return new \WP_Error(
                'missing_service_name',
                'Service name is required.'
            );
        }

        if (strlen($name) > 190) {
            return new \WP_Error(
                'service_name_too_long',
                'Service name cannot exceed 190 characters.'
            );
        }

        // Validate category.
        if ($category === '') {
            return new \WP_Error(
                'missing_service_category',
                'Service category is required.'
            );
        }

        if (strlen($category) > 100) {
            return new \WP_Error(
                'service_category_too_long',
                'Service category cannot exceed 100 characters.'
            );
        }

        // Validate price.
        $normalized_price = $this->normalizePrice($base_price);

        if (is_wp_error($normalized_price)) {
            return $normalized_price;
        }

        // Validate estimated duration.
        if (
            filter_var(
                $duration,
                FILTER_VALIDATE_INT
            ) === false ||
            (int) $duration < 1 ||
            (int) $duration > 65535
        ) {
            return new \WP_Error(
                'invalid_service_duration',
                'Estimated duration must be between 1 and 65535 minutes.'
            );
        }

        // Generate a URL-friendly slug.
        $slug = sanitize_title($name);

        if ($slug === '') {
            return new \WP_Error(
                'invalid_service_slug',
                'Unable to generate a valid service slug.'
            );
        }

        // Prevent duplicate slugs.
        if ($this->services->findBySlug($slug)) {
            return new \WP_Error(
                'duplicate_service_slug',
                'A service with this name already exists.'
            );
        }

        // Persist the service.
        $service_id = $this->services->create([
            'name' => $name,
            'slug' => $slug,
            'description' => $description !== ''
                ? $description
                : null,
            'category' => $category,
            'base_price' => $normalized_price,
            'estimated_duration' => (int) $duration,
        ]);

        if ($service_id === false) {
            return new \WP_Error(
                'service_creation_failed',
                'Unable to create the service.'
            );
        }

        return $service_id;
    }

    /**
     * Update an existing service.
     *
     * Returns true on success or WP_Error on failure.
     */
    public function update(
        int $service_id,
        array $data
    ): true|\WP_Error {
        $service = $this->services->find($service_id);

        if (!$service) {
            return new \WP_Error(
                'service_not_found',
                'Service not found.'
            );
        }

        $name = sanitize_text_field($data['name'] ?? '');
        $description = sanitize_textarea_field(
            $data['description'] ?? ''
        );
        $category = sanitize_text_field($data['category'] ?? '');

        $base_price = $data['base_price'] ?? '';
        $duration = $data['estimated_duration'] ?? '';

        // Validate service name.
        if ($name === '') {
            return new \WP_Error(
                'missing_service_name',
                'Service name is required.'
            );
        }

        if (strlen($name) > 190) {
            return new \WP_Error(
                'service_name_too_long',
                'Service name cannot exceed 190 characters.'
            );
        }

        // Validate category.
        if ($category === '') {
            return new \WP_Error(
                'missing_service_category',
                'Service category is required.'
            );
        }

        if (strlen($category) > 100) {
            return new \WP_Error(
                'service_category_too_long',
                'Service category cannot exceed 100 characters.'
            );
        }

        // Validate price.
        $normalized_price = $this->normalizePrice($base_price);

        if (is_wp_error($normalized_price)) {
            return $normalized_price;
        }

        // Validate estimated duration.
        if (
            filter_var(
                $duration,
                FILTER_VALIDATE_INT
            ) === false ||
            (int) $duration < 1 ||
            (int) $duration > 65535
        ) {
            return new \WP_Error(
                'invalid_service_duration',
                'Estimated duration must be between 1 and 65535 minutes.'
            );
        }

        // Generate a URL-friendly slug.
        $slug = sanitize_title($name);

        if ($slug === '') {
            return new \WP_Error(
                'invalid_service_slug',
                'Unable to generate a valid service slug.'
            );
        }

        // Prevent duplicate slugs, excluding the current service.
        $existing = $this->services->findBySlug($slug);

        if ($existing && (int) $existing->id !== $service_id) {
            return new \WP_Error(
                'duplicate_service_slug',
                'Another service with this name already exists.'
            );
        }

        // Persist changes.
        $updated = $this->services->update(
            $service_id,
            [
                'name' => $name,
                'slug' => $slug,
                'description' => $description !== ''
                    ? $description
                    : null,
                'category' => $category,
                'base_price' => $normalized_price,
                'estimated_duration' => (int) $duration,
            ]
        );

        if (!$updated) {
            return new \WP_Error(
                'service_update_failed',
                'Unable to update the service.'
            );
        }

        return true;
    }

    /**
     * Activate or deactivate a service.
     */
    public function updateStatus(
        int $service_id,
        string $status
    ): true|\WP_Error {
        $service = $this->services->find($service_id);

        if (!$service) {
            return new \WP_Error(
                'service_not_found',
                'Service not found.'
            );
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            return new \WP_Error(
                'invalid_service_status',
                'Service status must be active or inactive.'
            );
        }

        if ($service->status === $status) {
            return true;
        }

        $updated = $this->services->updateStatus(
            $service_id,
            $status
        );

        if (!$updated) {
            return new \WP_Error(
                'service_status_update_failed',
                'Unable to update service status.'
            );
        }

        return true;
    }
}
