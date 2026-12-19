<?php
declare(strict_types=1);

// Local database operator only. Never expose a student directory to tutors.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/language chatbot/config/database.php';
function positiveId(string $input): int {
    if (!preg_match('/^[1-9][0-9]{0,9}$/D', $input) || (int)$input > 4294967295) {
        throw new InvalidArgumentException('Use positive numeric user IDs.');
    }
    return (int)$input;
}
try {
    $pdo = Database::connection();
    $name = $pdo->query('SELECT DATABASE()')->fetchColumn();
    echo "Connected database: $name\n";
    if (getenv('TUTOR_PREVIEW') === '1' || strcasecmp($name, 'linguaflow_tutor_preview') === 0) {
        throw new RuntimeException('Preview is isolated. Select the team database.');
    }
    $args = array_slice($argv, 1);
    if (!$args) {
        $rows = $pdo->query("SELECT u.id,u.role,u.status,
            GROUP_CONCAT(ts.tutor_id ORDER BY ts.tutor_id) AS tutors
            FROM users u LEFT JOIN tutor_students ts ON ts.student_id=u.id
            WHERE u.role IN ('tutor','student') GROUP BY u.id,u.role,u.status ORDER BY u.role,u.id");
        echo "ID\tRole\tStatus\tAssigned tutor IDs\n";
        foreach ($rows as $row) echo implode("\t", array_values($row)) . "\n";
        echo "Dry run: php tools/tutor-assign.php TUTOR_ID STUDENT_ID [STUDENT_ID ...]\n";
        echo "To confirm append --apply=DATABASE_NAME. Only list approved student IDs.\n";
        exit;
    }
    $write = str_starts_with(end($args), '--apply=');
    if ($write && array_pop($args) !== '--apply='.$name) throw new RuntimeException('Database confirmation does not match.');
    if (count($args)<2) throw new InvalidArgumentException('Specify a tutor and at least one student.');
    $tutor = positiveId(array_shift($args));
    $students = array_unique(array_map('positiveId', $args));
    sort($students);
    $pdo->beginTransaction();
    $user = $pdo->prepare('SELECT role,status FROM users WHERE id=? FOR UPDATE');
    $check = $pdo->prepare('SELECT id FROM tutor_students WHERE tutor_id=? AND student_id=? FOR UPDATE');
    $add = $pdo->prepare('INSERT INTO tutor_students (tutor_id,student_id) VALUES (?,?)');
    foreach (array_merge([$tutor],$students) as $i=>$id) {
        $user->execute([$id]);
        $account = $user->fetch();
        $role = $i === 0 ? 'tutor' : 'student';
        if (!$account || $account['role'] !== $role || $account['status'] !== 'active') {
            throw new RuntimeException("ID $id must be an active $role.");
        }
    }
    foreach ($students as $student) {
        $check->execute([$tutor,$student]);
        $exists = (bool)$check->fetchColumn();
        echo "Tutor $tutor / Student $student: ".($exists ? 'already assigned' : 'new link')."\n";
        if (!$exists && $write) $add->execute([$tutor,$student]);
    }
    if ($write) { $pdo->commit(); echo "Committed. Refresh the dashboard.\n"; }
    else { $pdo->rollBack(); echo "Dry run only. No data changed.\n"; }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, ($e instanceof PDOException ? 'Check local DB credentials, users.status and tutor_students schema.' : $e->getMessage())."\n");
    exit(1);
}
