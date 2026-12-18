<?php
declare(strict_types=1);

/**
 * Conversation database operations.
 */
final class Conversation
{
    private ?PDO $pdo = null;

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    public function create(int $userId, string $title = 'New Conversation'): int
    {
        $stmt = $this->db()->prepare(
            'INSERT INTO conversations (user_id, title)
             VALUES (?, ?)'
        );

        $stmt->execute([$userId, $title]);

        return (int) $this->db()->lastInsertId();
    }

    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->db()->prepare(
            'SELECT id, user_id, title, created_at, updated_at
             FROM conversations
             WHERE id = ? AND user_id = ?
             LIMIT 1'
        );

        $stmt->execute([$id, $userId]);

        return $stmt->fetch() ?: null;
    }

    public function all(int $userId): array
    {
        $stmt = $this->db()->prepare(
            'SELECT
                c.id,
                c.title,
                c.created_at,
                c.updated_at,
                (
                    SELECT COUNT(*)
                    FROM chatbot_messages m
                    WHERE m.conversation_id = c.id
                ) AS message_count
             FROM conversations c
             WHERE c.user_id = ?
             ORDER BY c.updated_at DESC'
        );

        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

 public function updateLanguage(int $id, int $userId, string $language): void
{
    $stmt = $this->db()->prepare(
        'UPDATE conversations
         SET language = ?
         WHERE id = ? AND user_id = ?'
    );

    $stmt->execute([$language, $id, $userId]);
}

    public function rename(int $id, int $userId, string $title): bool
    {
        $stmt = $this->db()->prepare(
            'UPDATE conversations
             SET title = ?
             WHERE id = ? AND user_id = ?'
        );

        $stmt->execute([$title, $id, $userId]);

        return $stmt->rowCount() > 0;
    }


    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->db()->prepare(
            'DELETE FROM conversations
             WHERE id = ? AND user_id = ?'
        );

        $stmt->execute([$id, $userId]);

        return $stmt->rowCount() === 1;
    }
}

/**
 * Chatbot message database operations.
 */
final class Message
{
    private ?PDO $pdo = null;

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    public function create(
        int $conversationId,
        string $role,
        string $content
    ): int {
        if (!in_array($role, ['user', 'assistant'], true)) {
            throw new InvalidArgumentException('Invalid message role.');
        }

        $stmt = $this->db()->prepare(
            'INSERT INTO chatbot_messages
                (conversation_id, role, content)
             VALUES (?, ?, ?)'
        );

        $stmt->execute([$conversationId, $role, $content]);

        return (int) $this->db()->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db()->prepare(
            'SELECT *
             FROM chatbot_messages
             WHERE id = ?
             LIMIT 1'
        );

        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

   

public function forConversation(int $conversationId): array
{
    $stmt = $this->db()->prepare(
        'SELECT id, conversation_id, role, content, created_at
         FROM chatbot_messages
         WHERE conversation_id = ?
         ORDER BY id ASC'
    );

    $stmt->execute([$conversationId]);

    $messages = $stmt->fetchAll();

    $correctionModel = new Correction();
    $vocabularyModel = new Vocabulary();

    foreach ($messages as &$message) {
        $message['corrections'] = [];
        $message['vocabulary'] = [];

        if ($message['role'] === 'assistant') {
            $message['corrections'] = $correctionModel->forMessage(
                (int) $message['id']
            );

            $message['vocabulary'] = $vocabularyModel->forMessage(
                (int) $message['id']
            );
        }
    }

    unset($message);

    return $messages;
}


    public function delete(int $id): bool
    {
        $stmt = $this->db()->prepare(
            'DELETE FROM chatbot_messages WHERE id = ?'
        );

        $stmt->execute([$id]);

        return $stmt->rowCount() === 1;
    }
}



final class Vocabulary
{
    private ?PDO $pdo = null;

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    /**
     * Save a vocabulary word for a chatbot message.
     */
    public function create(
        int $messageId,
        string $word,
        string $meaning,
        string $example
    ): int {
        $stmt = $this->db()->prepare(
            'INSERT INTO vocabulary
                (message_id, word, meaning, example)
             VALUES (?, ?, ?, ?)'
        );

        $stmt->execute([
            $messageId,
            $word,
            $meaning,
            $example
        ]);

        return (int) $this->db()->lastInsertId();
    }

    /**
     * Get vocabulary belonging to a message.
     */
    public function forMessage(int $messageId): array
    {
        $stmt = $this->db()->prepare(
            'SELECT id, message_id, word, meaning, example, created_at
             FROM vocabulary
             WHERE message_id = ?
             ORDER BY id ASC'
        );

        $stmt->execute([$messageId]);

        return $stmt->fetchAll();
    }
}

