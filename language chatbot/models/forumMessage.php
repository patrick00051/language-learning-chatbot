<?php
class ForumMessage
{
    private const SELECT = 'SELECT m.id, m.room_id, m.user_id, m.body AS text, m.created_at,
                                   u.name AS author, u.role, r.name AS room_name
                            FROM forum_messages m
                            JOIN users u ON u.id = m.user_id
                            JOIN forum_rooms r ON r.id = m.room_id';

    /** Latest messages of a room, oldest first. $afterId > 0 returns only newer ones (for polling). */
    public function forRoom(int $roomId, int $afterId = 0, int $limit = 100): array
    {
        $rows = dbRows(self::SELECT . ' WHERE m.room_id = ? AND m.id > ? ORDER BY m.id DESC LIMIT ?', 'iii', [$roomId, $afterId, $limit]);
        return array_reverse($rows);
    }

    public function find(int $id): ?array
    {
        return dbRow(self::SELECT . ' WHERE m.id = ?', 'i', [$id]);
    }

    public function create(int $roomId, int $userId, string $body): int
    {
        return (int)dbExec('INSERT INTO forum_messages (room_id, user_id, body) VALUES (?, ?, ?)', 'iis', [$roomId, $userId, $body])->insert_id;
    }

    public function delete(int $id): void
    {
        dbExec('DELETE FROM forum_messages WHERE id = ?', 'i', [$id]);
    }

    private function filters(string $search, int $roomId): array
    {
        $like = '%' . $search . '%';
        return ["(? = '' OR m.body LIKE ? OR u.name LIKE ?) AND (? = 0 OR m.room_id = ?)", 'sssii', [$search, $like, $like, $roomId, $roomId]];
    }

    /** Admin "All messages" table. */
    public function search(string $search, int $roomId, int $limit, int $offset): array
    {
        [$where, $types, $params] = $this->filters($search, $roomId);
        return dbRows(self::SELECT . " WHERE $where ORDER BY m.id DESC LIMIT ? OFFSET ?", $types . 'ii', array_merge($params, [$limit, $offset]));
    }

    public function countSearch(string $search, int $roomId): int
    {
        [$where, $types, $params] = $this->filters($search, $roomId);
        return (int)dbRow("SELECT COUNT(*) AS c FROM forum_messages m JOIN users u ON u.id = m.user_id WHERE $where", $types, $params)['c'];
    }

    public function total(): int
    {
        return (int)dbRow('SELECT COUNT(*) AS c FROM forum_messages')['c'];
    }
}