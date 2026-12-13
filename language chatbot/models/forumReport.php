<?php
class ForumReport
{
    /** $message is a row from ForumMessage::find() */
    public function create(array $message, int $reporterId, string $reporterName, string $reason): int
    {
        return (int)dbExec('INSERT INTO forum_reports
                (message_id, room_name, author_id, author_name, message_text, reason, reported_by, reporter_name)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'isisssis', [$message['id'], $message['room_name'], $message['user_id'], $message['author'],
                         $message['text'], $reason, $reporterId, $reporterName])->insert_id;
    }

    public function alreadyReportedByUser(int $messageId, int $userId): bool
    {
        return dbRow("SELECT id FROM forum_reports WHERE message_id = ? AND reported_by = ? AND status = 'open'", 'ii', [$messageId, $userId]) !== null;
    }

    public function list(string $status): array
    {
        return dbRows("SELECT r.*, u.status AS author_status FROM forum_reports r
                       LEFT JOIN users u ON u.id = r.author_id
                       WHERE (? = '' OR r.status = ?) ORDER BY r.id DESC LIMIT 200", 'ss', [$status, $status]);
    }

    public function find(int $id): ?array
    {
        return dbRow('SELECT * FROM forum_reports WHERE id = ?', 'i', [$id]);
    }

    public function setStatus(int $id, string $status): void
    {
        dbExec('UPDATE forum_reports SET status = ? WHERE id = ?', 'si', [$status, $id]);
    }

    /** Close all open reports about one message (call BEFORE deleting the message). */
    public function closeForMessage(int $messageId, string $status): void
    {
        dbExec("UPDATE forum_reports SET status = ? WHERE message_id = ? AND status = 'open'", 'si', [$status, $messageId]);
    }

    /** Close all open reports about messages of a room (call BEFORE deleting the room). */
    public function closeForRoom(int $roomId): void
    {
        dbExec("UPDATE forum_reports SET status = 'removed' WHERE status = 'open'
                AND message_id IN (SELECT id FROM forum_messages WHERE room_id = ?)", 'i', [$roomId]);
    }

    public function counts(): array
    {
        $r = dbRow("SELECT SUM(status = 'open') AS open_count, SUM(status <> 'open') AS resolved_count FROM forum_reports");
        return ['open' => (int)($r['open_count'] ?? 0), 'resolved' => (int)($r['resolved_count'] ?? 0)];
    }
}