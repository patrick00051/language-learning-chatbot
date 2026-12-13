<?php
class ForumRoom
{
    public function all(): array
    {
        return dbRows('SELECT r.id, r.name, r.created_at,
                              (SELECT COUNT(*) FROM forum_messages m WHERE m.room_id = r.id) AS message_count
                       FROM forum_rooms r ORDER BY r.id');
    }

    public function find(int $id): ?array
    {
        return dbRow('SELECT * FROM forum_rooms WHERE id = ?', 'i', [$id]);
    }

    public function nameTaken(string $name, int $exceptId = 0): bool
    {
        return dbRow('SELECT id FROM forum_rooms WHERE LOWER(name) = LOWER(?) AND id <> ?', 'si', [$name, $exceptId]) !== null;
    }

    public function create(string $name): int
    {
        return (int)dbExec('INSERT INTO forum_rooms (name) VALUES (?)', 's', [$name])->insert_id;
    }

    public function rename(int $id, string $name): void
    {
        dbExec('UPDATE forum_rooms SET name = ? WHERE id = ?', 'si', [$name, $id]);
    }

    public function delete(int $id): void
    {
        dbExec('DELETE FROM forum_rooms WHERE id = ?', 'i', [$id]);
    }
}