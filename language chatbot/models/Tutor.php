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

    private const STORAGE = __DIR__ . '/../storage/tutor_resources/';

    public function resources(): array {
        $rows = $this->query('SELECT id,title,language,type,level,description,file_type,original_name FROM tutor_resources
            WHERE tutor_id=? ORDER BY id DESC')->fetchAll();
        foreach ($rows as &$row) {
            $row['file'] = $row['file_type'] === null ? null : [
                'name' => $row['original_name'],
                'kind' => $row['file_type'] === 'application/pdf' ? 'pdf' : 'image',
            ];
            unset($row['file_type'], $row['original_name']);
        }
        return $rows;
    }

    /** $file: validated upload ['tmp','mime','ext','name'] or null. */
    public function add(array $fields, ?array $file = null): void {
        $this->query('INSERT INTO tutor_resources(tutor_id,title,language,type,level,description)
            VALUES (?,?,?,?,?,?)', $fields);
        if ($file) $this->attach((int)$this->db->lastInsertId(), $file);
    }

    public function update(int $id, array $fields, ?array $file = null, bool $removeFile = false): bool
    {
        $current = $this->query('SELECT file_name FROM tutor_resources WHERE tutor_id=? AND id=?', [$id])->fetch();
        if ($current === false) return false;
        $stmt = $this->db->prepare(
            'UPDATE tutor_resources SET title=?, language=?, type=?, level=?, description=?
             WHERE tutor_id=? AND id=?'
        );
        $stmt->execute([...$fields, $this->id, $id]);
        if ($file) {
            $this->attach($id, $file);
        } elseif ($removeFile && $current['file_name'] !== null) {
            $this->query('UPDATE tutor_resources SET file_name=NULL,file_type=NULL,original_name=NULL WHERE tutor_id=? AND id=?', [$id]);
            $this->removeStored($current['file_name']);
        }
        return true;
    }

    public function owns(int $id): bool {
        return (bool)$this->query('SELECT 1 FROM tutor_resources WHERE tutor_id=? AND id=?', [$id])->fetchColumn();
    }

    /** MIME type of the stored file, or null when the resource has none (or is not owned). */
    public function fileType(int $id): ?string {
        $type = $this->query('SELECT file_type FROM tutor_resources WHERE tutor_id=? AND id=?', [$id])->fetchColumn();
        return is_string($type) ? $type : null;
    }

    /** Stored file for the owner: ['path','mime','name'] or null. */
    public function file(int $id): ?array {
        $row = $this->query('SELECT file_name,file_type,original_name FROM tutor_resources
            WHERE tutor_id=? AND id=? AND file_name IS NOT NULL', [$id])->fetch();
        if (!$row || !preg_match('/^[a-f0-9]{32}\.(pdf|png|jpg)$/D', $row['file_name'])) return null;
        $path = self::STORAGE . $row['file_name'];
        return is_file($path) ? ['path' => $path, 'mime' => $row['file_type'], 'name' => $row['original_name']] : null;
    }

    public function delete(int $id): bool {
        $name = $this->query('SELECT file_name FROM tutor_resources WHERE tutor_id=? AND id=?', [$id])->fetchColumn();
        $deleted = $this->query('DELETE FROM tutor_resources WHERE tutor_id=? AND id=?', [$id])->rowCount() === 1;
        if ($deleted && is_string($name)) $this->removeStored($name);
        return $deleted;
    }

    private function attach(int $id, array $file): void {
        if (!is_dir(self::STORAGE) && !mkdir(self::STORAGE, 0750, true) && !is_dir(self::STORAGE)) {
            throw new \RuntimeException('Upload folder unavailable.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $file['ext'];
        if (!move_uploaded_file($file['tmp'], self::STORAGE . $name)) {
            throw new \RuntimeException('Could not save the uploaded file.');
        }
        $old = $this->query('SELECT file_name FROM tutor_resources WHERE tutor_id=? AND id=?', [$id])->fetchColumn();
        $this->db->prepare('UPDATE tutor_resources SET file_name=?,file_type=?,original_name=? WHERE tutor_id=? AND id=?')
            ->execute([$name, $file['mime'], $file['name'], $this->id, $id]);
        if (is_string($old)) $this->removeStored($old);
    }

    private function removeStored(string $name): void {
        if (preg_match('/^[a-f0-9]{32}\.(pdf|png|jpg)$/D', $name) && is_file(self::STORAGE . $name)) {
            unlink(self::STORAGE . $name);
        }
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
