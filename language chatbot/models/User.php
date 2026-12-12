<?php
declare(strict_types=1);

final class User
{
    public function __construct(private ?PDO $pdo = null) {}

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    // CREATE
    public function create(string $name, string $email, string $hash, string $role): int
    {
        $stmt = $this->db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, $hash, $role]);
        return (int) $this->db()->lastInsertId();
    }

    // READ
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // UPDATE: do not accept role, email or password here.
    public function updateProfile(int $id, string $name, string $language, string $goal): void
    {
        $stmt = $this->db()->prepare('UPDATE users SET name = ?, preferred_language = ?, learning_goal = ? WHERE id = ?');
        $stmt->execute([$name, $language, $goal, $id]);
    }

    // DELETE: target is always the authenticated account.
    public function delete(int $id): bool
    {
        $stmt = $this->db()->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    // Whitelist public fields: password_hash is never returned to the client.
    public static function publicData(array $row): array
    {
        return ['id' => (int) $row['id'], 'name' => $row['name'], 'email' => $row['email'],
            'role' => $row['role'], 'preferredLanguage' => $row['preferred_language'],
            'learningGoal' => $row['learning_goal']];
    }
}
