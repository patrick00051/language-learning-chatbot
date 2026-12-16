
<?php
declare(strict_types=1);

final class ForumMessage
{
    private ?PDO $pdo = null;

    private const SELECT = '
        SELECT
            m.id,
            m.room_id,
            m.user_id,
            m.body AS text,
            m.created_at,
            u.name AS author,
            u.role,
            r.name AS room_name
        FROM forum_messages m
        JOIN users u ON u.id = m.user_id
        JOIN forum_rooms r ON r.id = m.room_id
    ';

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    /**
     * Latest messages of a room, oldest first.
     * afterId > 0 returns only newer messages (polling).
     */
    public function forRoom(
        int $roomId,
        int $afterId = 0,
        int $limit = 100
    ): array {
        $limit = max(1, min($limit, 100));

        $stmt = $this->db()->prepare(
            self::SELECT . '
            WHERE m.room_id = ? AND m.id > ?
            ORDER BY m.id DESC
            LIMIT ?'
        );

        $stmt->bindValue(1, $roomId, PDO::PARAM_INT);
        $stmt->bindValue(2, $afterId, PDO::PARAM_INT);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);

        $stmt->execute();

        return array_reverse($stmt->fetchAll());
    }

    /**
     * Find one message by ID.
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db()->prepare(
            self::SELECT . ' WHERE m.id = ? LIMIT 1'
        );

        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    /**
     * Create a new message.
     */
    public function create(
        int $roomId,
        int $userId,
        string $body
    ): int {
        $stmt = $this->db()->prepare(
            'INSERT INTO forum_messages (room_id, user_id, body)
             VALUES (?, ?, ?)'
        );

        $stmt->execute([$roomId, $userId, $body]);

        return (int) $this->db()->lastInsertId();
    }

    /**
     * Delete a message by ID.
     */
    public function delete(int $id): void
    {
        $stmt = $this->db()->prepare(
            'DELETE FROM forum_messages WHERE id = ?'
        );

        $stmt->execute([$id]);
    }

    /**
     * Build search filters for the admin messages table.
     */
    private function filters(
        string $search,
        int $roomId
    ): array {
        $like = '%' . $search . '%';

        return [
            "(? = '' OR m.body LIKE ? OR u.name LIKE ?)
             AND (? = 0 OR m.room_id = ?)",
            [$search, $like, $like, $roomId, $roomId]
        ];
    }

    /**
     * Admin: search all messages with pagination.
     */
    public function search(
        string $search,
        int $roomId,
        int $limit,
        int $offset
    ): array {
        [$where, $params] = $this->filters($search, $roomId);

        $stmt = $this->db()->prepare(
            self::SELECT . "
            WHERE $where
            ORDER BY m.id DESC
            LIMIT ? OFFSET ?"
        );

        foreach ($params as $index => $value) {
            $stmt->bindValue($index + 1, $value);
        }

        $stmt->bindValue(count($params) + 1, max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, max(0, $offset), PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Count messages matching the admin search filters.
     */
    public function countSearch(
        string $search,
        int $roomId
    ): int {
        [$where, $params] = $this->filters($search, $roomId);

        $stmt = $this->db()->prepare(
            "SELECT COUNT(*) AS c
             FROM forum_messages m
             JOIN users u ON u.id = m.user_id
             WHERE $where"
        );

        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Count all messages.
     */
    public function total(): int
    {
        $stmt = $this->db()->query(
            'SELECT COUNT(*) FROM forum_messages'
        );

        return (int) $stmt->fetchColumn();
    }
}
