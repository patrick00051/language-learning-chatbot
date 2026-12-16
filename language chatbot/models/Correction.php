
<?php
declare(strict_types=1);

final class Correction
{
    private ?PDO $pdo = null;

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    /**
     * Save a grammar correction for a chatbot message.
     */
    public function create(
        int $messageId,
        string $originalText,
        string $correctedText,
        ?string $explanation = null
    ): int {
        $stmt = $this->db()->prepare(
            'INSERT INTO corrections
                (message_id, original_text, corrected_text, explanation)
             VALUES (?, ?, ?, ?)'
        );

        $stmt->execute([
            $messageId,
            $originalText,
            $correctedText,
            $explanation
        ]);

        return (int) $this->db()->lastInsertId();
    }

    /**
     * Get corrections belonging to a message.
     */
    public function forMessage(int $messageId): array
    {
        $stmt = $this->db()->prepare(
            'SELECT id, message_id, original_text,
                    corrected_text, explanation, created_at
             FROM corrections
             WHERE message_id = ?
             ORDER BY id ASC'
        );

        $stmt->execute([$messageId]);

        return $stmt->fetchAll();
    }

    /**
     * Find one correction.
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db()->prepare(
            'SELECT *
             FROM corrections
             WHERE id = ?
             LIMIT 1'
        );

        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    /**
     * Delete a correction.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db()->prepare(
            'DELETE FROM corrections WHERE id = ?'
        );

        $stmt->execute([$id]);

        return $stmt->rowCount() === 1;
    }
}
