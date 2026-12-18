<?php
declare(strict_types=1);

final class User
{
    public function __construct(private ?PDO $pdo = null) {}

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    // ===================== CREATE =====================

    public function create(string $name, string $email, string $hash, string $role): int
    {
        $stmt = $this->db()->prepare(
            'INSERT INTO users (name, email, password_hash, role)
             VALUES (?, ?, ?, ?)'
        );

        $stmt->execute([$name, $email, $hash, $role]);

        return (int) $this->db()->lastInsertId();
    }

    // ===================== FIND =====================

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db()->prepare(
            'SELECT * FROM users WHERE email = ? LIMIT 1'
        );

        $stmt->execute([$email]);

        return $stmt->fetch() ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db()->prepare(
            'SELECT * FROM users WHERE id = ? LIMIT 1'
        );

        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    // ===================== PROFILE =====================
    // ===================== FORUM: ACTIVE MEMBERS =====================

public function activeMembers(): array
{
    $stmt = $this->db()->prepare(
        "SELECT id, name, role
         FROM users
         WHERE status = 'active'
         AND role IN ('student', 'tutor')
         ORDER BY name ASC"
    );

    $stmt->execute();

    return $stmt->fetchAll();
}

    public function updateProfile(
        int $id,
        string $name,
        string $language,
        string $goal
    ): void {
        $stmt = $this->db()->prepare(
            'UPDATE users
             SET name = ?, preferred_language = ?, learning_goal = ?
             WHERE id = ?'
        );

        $stmt->execute([$name, $language, $goal, $id]);
    }

    // ===================== ADMIN: SEARCH AND FILTER =====================

    private function buildSearchFilters(
        string $search,
        string $role,
        string $status
    ): array {
        $conditions = [];
        $params = [];

        if ($search !== '') {
            $conditions[] = '(name LIKE ? OR email LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        if ($role !== '') {
            $conditions[] = 'role = ?';
            $params[] = $role;
        }

        if ($status !== '') {
            $conditions[] = 'status = ?';
            $params[] = $status;
        }

        $where = $conditions
            ? ' WHERE ' . implode(' AND ', $conditions)
            : '';

        return [$where, $params];
    }

    public function countSearch(
        string $search,
        string $role,
        string $status
    ): int {
        [$where, $params] = $this->buildSearchFilters(
            $search,
            $role,
            $status
        );

        $stmt = $this->db()->prepare(
            'SELECT COUNT(*) FROM users' . $where
        );

        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function search(
        string $search,
        string $role,
        string $status,
        int $limit,
        int $offset
    ): array {
        [$where, $params] = $this->buildSearchFilters(
            $search,
            $role,
            $status
        );

        $sql = 'SELECT id, name, email, role, status,
                       preferred_language, learning_goal, created_at
                FROM users' . $where . '
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?';

        $stmt = $this->db()->prepare($sql);

        foreach ($params as $index => $value) {
            $stmt->bindValue($index + 1, $value, PDO::PARAM_STR);
        }

        $stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll();
    }

    // ===================== ADMIN: CHECK EMAIL =====================

    public function emailTaken(string $email, int $excludeId = 0): bool
    {
        $stmt = $this->db()->prepare(
            'SELECT id FROM users
             WHERE email = ? AND id != ?
             LIMIT 1'
        );

        $stmt->execute([$email, $excludeId]);

        return (bool) $stmt->fetch();
    }

    // ===================== ADMIN: UPDATE =====================

    
public function update(
    int $id,
    string $name,
    string $email,
    string $role,
    string $preferredLanguage,
    string $learningGoal
): void {
    $stmt = $this->db()->prepare(
        'UPDATE users
         SET name = ?, email = ?, role = ?,
             preferred_language = ?, learning_goal = ?
         WHERE id = ?'
    );

    $stmt->execute([
        $name,
        $email,
        $role,
        $preferredLanguage,
        $learningGoal,
        $id
    ]);
}


    public function updateRole(int $id, string $role): void
    {
        $stmt = $this->db()->prepare(
            'UPDATE users SET role = ? WHERE id = ?'
        );

        $stmt->execute([$role, $id]);
    }

    public function updateStatus(int $id, string $status): void
    {
        $stmt = $this->db()->prepare(
            'UPDATE users SET status = ? WHERE id = ?'
        );

        $stmt->execute([$status, $id]);
    }

    public function countOtherAdmins(int $excludeId): int
    {
        $stmt = $this->db()->prepare(
            "SELECT COUNT(*) FROM users
             WHERE role = 'admin'
             AND status = 'active'
             AND id != ?"
        );

        $stmt->execute([$excludeId]);

        return (int) $stmt->fetchColumn();
    }

    // ===================== DELETE =====================

    public function delete(int $id): bool
    {
        $stmt = $this->db()->prepare(
            'DELETE FROM users WHERE id = ?'
        );

        $stmt->execute([$id]);

        return $stmt->rowCount() === 1;
    }

    // ===================== PUBLIC USER DATA =====================

    public static function publicData(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'email' => $row['email'],
            'role' => $row['role'],
            'status' => $row['status'] ?? null,
            'preferredLanguage' => $row['preferred_language'],
            'learningGoal' => $row['learning_goal']
        ];
    }
}
