<?php
namespace LinguaFlow;

final class Tutor {
    public function __construct(private \PDO $db, private int $id) {}

    private function query(string $sql, array $values = []): \PDOStatement {
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$this->id, ...$values]);
        return $stmt;
    }

    public function dashboard(): array {
        $recent = $this->query('SELECT u.name,u.preferred_language AS language,p.title AS question,p.created_at AS time
            FROM tutor_posts p JOIN tutor_students s ON s.id=p.enrollment_id JOIN users u ON u.id=s.student_id
            WHERE s.tutor_id=? AND u.role=\'student\' AND u.status=\'active\' ORDER BY p.created_at DESC,p.id DESC LIMIT 3')->fetchAll();
        return [
            'students' => (int)$this->query('SELECT COUNT(*) FROM tutor_students s JOIN users u ON u.id=s.student_id WHERE s.tutor_id=? AND u.role=\'student\' AND u.status=\'active\'')->fetchColumn(),
            'resources' => (int)$this->query('SELECT COUNT(*) FROM tutor_resources WHERE tutor_id=?')->fetchColumn(),
            'discussions' => (int)$this->query('SELECT COUNT(*) FROM tutor_posts p JOIN tutor_students s
                ON s.id=p.enrollment_id JOIN users u ON u.id=s.student_id WHERE s.tutor_id=? AND u.role=\'student\' AND u.status=\'active\'')->fetchColumn(),
            'recent' => $recent
        ];
    }

    public function students(): array {
        return $this->query('SELECT u.id,u.name,u.email,COALESCE(sp.language,u.preferred_language) AS language,COALESCE(sp.proficiency_level,s.level) AS level,s.progress
            FROM tutor_students s JOIN users u ON u.id=s.student_id LEFT JOIN student_progress sp ON sp.id=(SELECT x.id FROM student_progress x
            WHERE x.student_id=u.id ORDER BY x.updated_at DESC,x.id DESC LIMIT 1)
            WHERE s.tutor_id=? AND u.role=\'student\' AND u.status=\'active\' ORDER BY u.name')->fetchAll();
    }

    public function resources(): array {
        return $this->query('SELECT id,title,language,type,level,description FROM tutor_resources
            WHERE tutor_id=? ORDER BY id DESC')->fetchAll();
    }

    public function add(array $fields): void {
        $this->query('INSERT INTO tutor_resources(tutor_id,title,language,type,level,description)
            VALUES (?,?,?,?,?,?)', $fields);
    }

    public function update(int $id, array $fields): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE tutor_resources SET title=?, language=?, type=?, level=?, description=?
             WHERE tutor_id=? AND id=?'
        );
        $stmt->execute([...$fields, $this->id, $id]);
        if ($stmt->rowCount() > 0) return true;

        // MySQL reports zero changes when saving identical values.
        return (bool) $this->query(
            'SELECT 1 FROM tutor_resources WHERE tutor_id=? AND id=?', [$id]
        )->fetchColumn();
    }

    public function delete(int $id): bool {
        return $this->query('DELETE FROM tutor_resources WHERE tutor_id=? AND id=?', [$id])->rowCount() === 1;
    }

    public function forum(): array {
        $rows = $this->query('SELECT p.id,u.name AS student,u.preferred_language AS language,p.title,p.message,
            p.created_at AS date,c.body FROM tutor_posts p JOIN tutor_students s ON s.id=p.enrollment_id JOIN users u ON u.id=s.student_id
            LEFT JOIN tutor_comments c ON c.post_id=p.id
            WHERE s.tutor_id=? AND u.role=\'student\' AND u.status=\'active\' ORDER BY p.created_at DESC,p.id DESC,c.id');
        $posts = [];
        foreach ($rows as $row) {
            $body = $row['body'];
            unset($row['body']);
            $id = $row['id'];
            $posts[$id] ??= $row + ['replies' => []];
            if ($body !== null) {
                $posts[$id]['replies'][] = ['author'=>'Tutor', 'text'=>$body];
            }
        }
        return array_values($posts);
    }

    public function reply(int $id, string $body): bool {
        $stmt = $this->db->prepare('INSERT INTO tutor_comments(post_id,body)
            SELECT p.id,? FROM tutor_posts p JOIN tutor_students s ON p.enrollment_id=s.id JOIN users u ON u.id=s.student_id
            WHERE s.tutor_id=? AND u.role=\'student\' AND u.status=\'active\' AND p.id=?');
        $stmt->execute([$body, $this->id, $id]);
        return $stmt->rowCount() === 1;
    }
}
