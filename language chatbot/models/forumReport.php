
<?php
declare(strict_types=1);

final class ForumReport
{
    private ?PDO $pdo = null;

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    /**
     * Create a report.
     * $message is a row from ForumMessage::find().
     */
    public function create(
        array $message,
        int $reporterId,
        string $reporterName,
        string $reason
    ): int {
        $stmt = $this->db()->prepare(
            'INSERT INTO forum_reports
                (message_id, room_name, author_id, author_name,
                 message_text, reason, reported_by, reporter_name)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $message['id'],
            $message['room_name'],
            $message['user_id'],
            $message['author'],
            $message['text'],
            $reason,
            $reporterId,
            $reporterName
        ]);

        return (int) $this->db()->lastInsertId();
    }

    /**
     * Check whether a user already has an open report
     * about a particular message.
     */
    public function alreadyReportedByUser(
        int $messageId,
        int $userId
    ): bool {
        $stmt = $this->db()->prepare(
            "SELECT id
             FROM forum_reports
             WHERE message_id = ?
             AND reported_by = ?
             AND status = 'open'
             LIMIT 1"
        );

        $stmt->execute([$messageId, $userId]);

        return $stmt->fetch() !== false;
    }

    /**
     * List reports, optionally filtered by status.
     */
    public function list(string $status): array
    {
        $stmt = $this->db()->prepare(
            "SELECT r.*, u.status AS author_status
             FROM forum_reports r
             LEFT JOIN users u ON u.id = r.author_id
             WHERE (? = '' OR r.status = ?)
             ORDER BY r.id DESC
             LIMIT 200"
        );

        $stmt->execute([$status, $status]);

        return $stmt->fetchAll();
    }

    /**
     * Find a report by ID.
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db()->prepare(
            'SELECT * FROM forum_reports WHERE id = ? LIMIT 1'
        );

        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    /**
     * Update a report status.
     */
    public function setStatus(int $id, string $status): void
    {
        $stmt = $this->db()->prepare(
            'UPDATE forum_reports SET status = ? WHERE id = ?'
        );

        $stmt->execute([$status, $id]);
    }

    /**
     * Close all open reports about one message.
     * Call BEFORE deleting the message.
     */
    public function closeForMessage(
        int $messageId,
        string $status
    ): void {
        $stmt = $this->db()->prepare(
            "UPDATE forum_reports
             SET status = ?
             WHERE message_id = ?
             AND status = 'open'"
        );

        $stmt->execute([$status, $messageId]);
    }

    /**
     * Close all open reports about messages of a room.
     * Call BEFORE deleting the room.
     */
    public function closeForRoom(int $roomId): void
    {
        $stmt = $this->db()->prepare(
            "UPDATE forum_reports
             SET status = 'removed'
             WHERE status = 'open'
             AND message_id IN (
                 SELECT id
                 FROM forum_messages
                 WHERE room_id = ?
             )"
        );

        $stmt->execute([$roomId]);
    }

    /**
     * Count open and resolved reports.
     */
    public function counts(): array
    {
        $stmt = $this->db()->query(
            "SELECT
                SUM(status = 'open') AS open_count,
                SUM(status <> 'open') AS resolved_count
             FROM forum_reports"
        );

        $result = $stmt->fetch();

        return [
            'open' => (int) ($result['open_count'] ?? 0),
            'resolved' => (int) ($result['resolved_count'] ?? 0)
        ];
    }
}
