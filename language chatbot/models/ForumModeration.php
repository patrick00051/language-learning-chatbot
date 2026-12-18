<?php
declare(strict_types=1);

/** Admin-only forum queries: reports, messages and discussion groups (rooms). */
final class ForumModeration
{
    public const REPORT_STATUSES = ['open', 'removed', 'dismissed'];

    public function __construct(private ?PDO $pdo = null) {}

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    // Run a query. Whole numbers are bound as integers (needed for LIMIT / OFFSET).
    private function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db()->prepare($sql);
        foreach (array_values($params) as $i => $value) {
            $stmt->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt;
    }

    // ===================== STAT CARDS =====================

    public function stats(): array
    {
        $r = $this->run("SELECT
                (SELECT COUNT(*) FROM forum_reports WHERE status = 'open')  AS open_reports,
                (SELECT COUNT(*) FROM forum_reports WHERE status <> 'open') AS resolved_reports,
                (SELECT COUNT(*) FROM forum_messages)                       AS total_messages,
                (SELECT COUNT(*) FROM forum_rooms)                          AS groups_count")->fetch();
        return ['open_reports' => (int) $r['open_reports'], 'resolved_reports' => (int) $r['resolved_reports'],
                'total_messages' => (int) $r['total_messages'], 'groups' => (int) $r['groups_count']];
    }

    // ===================== REPORTS =====================

    // $status = 'open' | 'removed' | 'dismissed', or '' for all reports.
    public function reports(string $status): array
    {
        $rows = $this->run("SELECT r.id, r.message_id, r.room_name, r.author_id, r.author_name, r.message_text,
                                   r.reason, r.reporter_name, r.status, r.created_at, u.status AS author_status
                            FROM forum_reports r
                            LEFT JOIN users u ON u.id = r.author_id
                            WHERE (? = '' OR r.status = ?)
                            ORDER BY r.id DESC LIMIT 200", [$status, $status])->fetchAll();
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['message_id'] = $row['message_id'] === null ? null : (int) $row['message_id'];
            $row['author_id'] = $row['author_id'] === null ? null : (int) $row['author_id'];
        }
        return $rows;
    }

    public function findReport(int $id): ?array
    {
        return $this->run('SELECT * FROM forum_reports WHERE id = ? LIMIT 1', [$id])->fetch() ?: null;
    }

    public function setReportStatus(int $id, string $status): void
    {
        $this->run('UPDATE forum_reports SET status = ? WHERE id = ?', [$status, $id]);
    }
        public function setUserStatus(int $id, string $status): void
    {
        $this->run('UPDATE users SET status = ? WHERE id = ?', [$status, $id]);
    }

    // ===================== MESSAGES =====================

    public function findMessage(int $id): ?array
    {
        return $this->run('SELECT id FROM forum_messages WHERE id = ? LIMIT 1', [$id])->fetch() ?: null;
    }

    // Escape % and _ so a search for "50%" is not treated as a wildcard.
    private function like(string $search): string
    {
        return '%' . addcslashes($search, '%_\\') . '%';
    }

    public function searchMessages(string $search, int $roomId, int $limit, int $offset): array
    {
        $like = $this->like($search);
        $rows = $this->run("SELECT m.id, m.room_id, m.user_id, m.body AS text, m.created_at,
                                   u.name AS author, u.role, r.name AS room_name
                            FROM forum_messages m
                            JOIN users u ON u.id = m.user_id
                            JOIN forum_rooms r ON r.id = m.room_id
                            WHERE (? = '' OR m.body LIKE ? OR u.name LIKE ?) AND (? = 0 OR m.room_id = ?)
                            ORDER BY m.id DESC LIMIT ? OFFSET ?",
                           [$search, $like, $like, $roomId, $roomId, $limit, $offset])->fetchAll();
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
        }
        return $rows;
    }

    public function countMessages(string $search, int $roomId): int
    {
        $like = $this->like($search);
        return (int) $this->run("SELECT COUNT(*) FROM forum_messages m
                                 JOIN users u ON u.id = m.user_id
                                 WHERE (? = '' OR m.body LIKE ? OR u.name LIKE ?) AND (? = 0 OR m.room_id = ?)",
                                [$search, $like, $like, $roomId, $roomId])->fetchColumn();
    }

    // Delete one message and mark its open reports as removed (reports keep a copy of the text).
    public function deleteMessage(int $id): void
    {
        $this->db()->beginTransaction();
        try {
            $this->run("UPDATE forum_reports SET status = 'removed' WHERE message_id = ? AND status = 'open'", [$id]);
            $this->run('DELETE FROM forum_messages WHERE id = ?', [$id]);
            $this->db()->commit();
        } catch (Throwable $e) {
            $this->db()->rollBack();
            throw $e;
        }
    }

    // ===================== DISCUSSION GROUPS (rooms) =====================

    public function rooms(): array
    {
        $rows = $this->run('SELECT r.id, r.name, COUNT(m.id) AS messages
                            FROM forum_rooms r
                            LEFT JOIN forum_messages m ON m.room_id = r.id
                            GROUP BY r.id, r.name ORDER BY r.id')->fetchAll();
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['messages'] = (int) $row['messages'];
        }
        return $rows;
    }

    public function findRoom(int $id): ?array
    {
        return $this->run('SELECT id, name FROM forum_rooms WHERE id = ? LIMIT 1', [$id])->fetch() ?: null;
    }

    public function roomNameTaken(string $name, int $exceptId = 0): bool
    {
        return $this->run('SELECT id FROM forum_rooms WHERE LOWER(name) = LOWER(?) AND id <> ? LIMIT 1', [$name, $exceptId])->fetch() !== false;
    }

    public function createRoom(string $name): int
    {
        $this->run('INSERT INTO forum_rooms (name) VALUES (?)', [$name]);
        return (int) $this->db()->lastInsertId();
    }

    // Rename a room and the room name saved on its old reports.
    public function renameRoom(int $id, string $oldName, string $newName): void
    {
        $this->db()->beginTransaction();
        try {
            $this->run('UPDATE forum_rooms SET name = ? WHERE id = ?', [$newName, $id]);
            $this->run('UPDATE forum_reports SET room_name = ? WHERE room_name = ?', [$newName, $oldName]);
            $this->db()->commit();
        } catch (Throwable $e) {
            $this->db()->rollBack();
            throw $e;
        }
    }

    // Delete a room with all its messages (the database cascades them). Open reports are closed first.
    public function deleteRoom(int $id): void
    {
        $this->db()->beginTransaction();
        try {
            $this->run("UPDATE forum_reports SET status = 'removed' WHERE status = 'open'
                        AND message_id IN (SELECT id FROM forum_messages WHERE room_id = ?)", [$id]);
            $this->run('DELETE FROM forum_rooms WHERE id = ?', [$id]);
            $this->db()->commit();
        } catch (Throwable $e) {
            $this->db()->rollBack();
            throw $e;
        }
    }
}