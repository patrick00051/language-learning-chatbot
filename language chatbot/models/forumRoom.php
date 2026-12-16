
<?php
declare(strict_types=1);

final class ForumRoom
{
    private ?PDO $pdo = null;

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    /**
     * Get all discussion rooms with their message counts.
     */
    public function all(): array
    {
        $stmt = $this->db()->query(
            'SELECT
                r.id,
                r.name,
                r.created_at,
                (
                    SELECT COUNT(*)
                    FROM forum_messages m
                    WHERE m.room_id = r.id
                ) AS message_count
             FROM forum_rooms r
             ORDER BY r.id'
        );

        return $stmt->fetchAll();
    }

    /**
     * Find a room by ID.
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db()->prepare(
            'SELECT * FROM forum_rooms WHERE id = ? LIMIT 1'
        );

        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    /**
     * Check whether a room name already exists.
     * $exceptId excludes the current room when renaming.
     */
    public function nameTaken(
        string $name,
        int $exceptId = 0
    ): bool {
        $stmt = $this->db()->prepare(
            'SELECT id
             FROM forum_rooms
             WHERE LOWER(name) = LOWER(?)
             AND id <> ?
             LIMIT 1'
        );

        $stmt->execute([$name, $exceptId]);

        return $stmt->fetch() !== false;
    }

    /**
     * Create a discussion room.
     */
    public function create(string $name): int
    {
        $stmt = $this->db()->prepare(
            'INSERT INTO forum_rooms (name) VALUES (?)'
        );

        $stmt->execute([$name]);

        return (int) $this->db()->lastInsertId();
    }

    /**
     * Rename a discussion room.
     */
    public function rename(int $id, string $name): void
    {
        $stmt = $this->db()->prepare(
            'UPDATE forum_rooms SET name = ? WHERE id = ?'
        );

        $stmt->execute([$name, $id]);
    }

    /**
     * Delete a discussion room.
     */
    public function delete(int $id): void
    {
        $stmt = $this->db()->prepare(
            'DELETE FROM forum_rooms WHERE id = ?'
        );

        $stmt->execute([$id]);
    }
}
