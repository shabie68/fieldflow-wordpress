<?php

namespace FieldFlow\Repositories;

defined('ABSPATH') || exit;

final class NotificationRepository
{
    private string $table;

    public function __construct()
    {
        global $wpdb;

        $this->table = $wpdb->prefix . 'notification_logs';
    }

    public function create(array $data): int|false
    {
        global $wpdb;

        $result = $wpdb->insert(
            $this->table,
            [
                'booking_id' => $data['booking_id'] ?? null,
                'technician_id' => $data['technician_id'] ?? null,
                'recipient_email' => $data['recipient_email'],
                'notification_type' => $data['notification_type'],
                'subject' => $data['subject'],
                'status' => $data['status'] ?? 'pending',
                'error_message' => $data['error_message'] ?? null,
                'created_at' => current_time('mysql'),
            ],
            [
                '%d',
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
            ]
        );

        return $result ? (int) $wpdb->insert_id : false;
    }

    public function find(int $id): ?object
    {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table} WHERE id = %d",
                $id
            )
        );
    }

    public function claimForRetry(int $id): bool
    {
        global $wpdb;

        $updated = $wpdb->update(
            $this->table,
            ['status' => 'processing'],
            [
                'id' => $id,
                'status' => 'failed',
            ],
            ['%s'],
            ['%d', '%s']
        );

        return $updated === 1;
    }

    public function releaseFailedRetry(int $id): void
    {
        global $wpdb;

        $wpdb->update(
            $this->table,
            ['status' => 'failed'],
            [
                'id' => $id,
                'status' => 'processing',
            ],
            ['%s'],
            ['%d', '%s']
        );
    }

    public function completeRetry(int $id): void
    {
        global $wpdb;

        $wpdb->update(
            $this->table,
            ['status' => 'retried'],
            [
                'id' => $id,
                'status' => 'processing',
            ],
            ['%s'],
            ['%d', '%s']
        );
    }

    public function findByBookingId(int $booking_id): array
    {
        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$this->table}
                 WHERE booking_id = %d
                 ORDER BY created_at DESC, id DESC",
                $booking_id
            )
        ) ?: [];
    }

    public function latest(int $limit = 50): array
    {
        global $wpdb;

        $limit = max(1, min(200, $limit));

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$this->table}
                 ORDER BY created_at DESC, id DESC
                 LIMIT %d",
                $limit
            )
        ) ?: [];
    }


    public function count(string $status = '', string $type = ''): int
    {
        global $wpdb;

        $where = [];
        $values = [];

        if ($status !== '') {
            $where[] = 'status = %s';
            $values[] = $status;
        }

        if ($type !== '') {
            $where[] = 'notification_type = %s';
            $values[] = $type;
        }

        $sql = "SELECT COUNT(*) FROM {$this->table}";

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        if ($values) {
            $sql = $wpdb->prepare($sql, ...$values);
        }

        return (int) $wpdb->get_var($sql);
    }

    public function paginate(
        int $page = 1,
        int $per_page = 20,
        string $status = '',
        string $type = ''
    ): array {
        global $wpdb;

        $page = max(1, $page);
        $per_page = max(1, min(100, $per_page));
        $offset = ($page - 1) * $per_page;

        $where = [];
        $values = [];

        if ($status !== '') {
            $where[] = 'status = %s';
            $values[] = $status;
        }

        if ($type !== '') {
            $where[] = 'notification_type = %s';
            $values[] = $type;
        }

        $sql = "SELECT * FROM {$this->table}";

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d';

        $values[] = $per_page;
        $values[] = $offset;

        return $wpdb->get_results(
            $wpdb->prepare($sql, ...$values)
        ) ?: [];
    }

}
