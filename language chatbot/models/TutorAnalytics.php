<?php
declare(strict_types=1);

final class TutorAnalytics
{
    public function __construct(private ?PDO $pdo = null) {}

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    // Get students assigned to this tutor
    // Each student appears only once, with their latest progress record.
    public function getStudents(int $tutorId): array
    {
        $stmt = $this->db()->prepare(
            "SELECT
                u.id,
                u.name,
                u.email,
                COALESCE(sp.language, u.preferred_language) AS language,
                COALESCE(sp.proficiency_level, ts.level) AS level,
                sp.weak_area
             FROM tutor_students ts
             INNER JOIN users u ON u.id = ts.student_id
             LEFT JOIN student_progress sp
                ON sp.id = (
                    SELECT sp2.id
                    FROM student_progress sp2
                    WHERE sp2.student_id = u.id
                    ORDER BY sp2.updated_at DESC, sp2.id DESC
                    LIMIT 1
                )
             WHERE ts.tutor_id = ?
               AND u.role = 'student' AND u.status = 'active'
             ORDER BY u.name"
        );

        $stmt->execute([$tutorId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get total number of assigned students
    public function getStudentCount(int $tutorId): int
    {
        $stmt = $this->db()->prepare(
            "SELECT COUNT(DISTINCT u.id)
             FROM tutor_students ts
             INNER JOIN users u ON u.id = ts.student_id
             WHERE ts.tutor_id = ?
               AND u.role = 'student' AND u.status = 'active'"
        );

        $stmt->execute([$tutorId]);

        return (int) $stmt->fetchColumn();
    }

    // Get quiz averages for assigned students
    public function getQuizScores(int $tutorId): array
    {
        $stmt = $this->db()->prepare(
            "SELECT
                u.id AS student_id,
                u.name AS student_name,
                ROUND(AVG(q.score), 2) AS average_score,
                COUNT(q.id) AS quiz_count
             FROM users u
             INNER JOIN tutor_students ts
                ON ts.student_id = u.id
             LEFT JOIN quiz_results q
                ON q.student_id = u.id
             WHERE ts.tutor_id = ?
               AND u.role = 'student' AND u.status = 'active'
             GROUP BY u.id, u.name
             ORDER BY u.name"
        );

        $stmt->execute([$tutorId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get completed learning sessions for each day this week
    public function getWeeklyActivity(int $tutorId): array
    {
        $stmt = $this->db()->prepare(
            "SELECT
                DATE(session_date) AS session_day,
                COUNT(*) AS sessions
             FROM learning_sessions ls
             JOIN tutor_students ts ON ts.tutor_id=ls.tutor_id AND ts.student_id=ls.student_id
             JOIN users u ON u.id=ts.student_id
             WHERE ls.tutor_id = ? AND u.role='student' AND u.status='active'
               AND ls.status = 'completed'
               AND session_date >= DATE_SUB(
                    CURDATE(),
                    INTERVAL WEEKDAY(CURDATE()) DAY
               )
               AND session_date < DATE_ADD(
                    DATE_SUB(
                        CURDATE(),
                        INTERVAL WEEKDAY(CURDATE()) DAY
                    ),
                    INTERVAL 7 DAY
               )
             GROUP BY DATE(session_date)
             ORDER BY session_day"
        );

        $stmt->execute([$tutorId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get proficiency distribution using each student's latest progress
    public function getProficiencyLevels(int $tutorId): array
    {
        $stmt = $this->db()->prepare(
            "SELECT
                COALESCE(sp.proficiency_level, ts.level) AS proficiency_level,
                COUNT(DISTINCT ts.student_id) AS student_count
             FROM tutor_students ts
             INNER JOIN users u ON u.id = ts.student_id
             LEFT JOIN student_progress sp ON sp.id = (
                 SELECT sp2.id FROM student_progress sp2
                 WHERE sp2.student_id = ts.student_id
                 ORDER BY sp2.updated_at DESC, sp2.id DESC LIMIT 1
             )
             WHERE ts.tutor_id = ? AND u.role = 'student' AND u.status = 'active'
             GROUP BY COALESCE(sp.proficiency_level, ts.level)"
        );

        $stmt->execute([$tutorId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get the most common mistakes
    public function getCommonMistakes(int $tutorId): array
    {
        $stmt = $this->db()->prepare(
            "SELECT
                sm.language,
                sm.mistake_text,
                SUM(sm.occurrence_count) AS occurrences
             FROM student_mistakes sm
             INNER JOIN tutor_students ts
                ON ts.student_id = sm.student_id
             INNER JOIN users u
                ON u.id = ts.student_id
             WHERE ts.tutor_id = ?
               AND u.role = 'student' AND u.status = 'active'
             GROUP BY sm.language, sm.mistake_text
             ORDER BY occurrences DESC
             LIMIT 10"
        );

        $stmt->execute([$tutorId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Calculate a student's performance trend using quiz history
    private function getStudentTrend(int $studentId): string
    {
        $stmt = $this->db()->prepare(
            "SELECT score
             FROM quiz_results
             WHERE student_id = ?
             ORDER BY completed_at DESC, id DESC
             LIMIT 6"
        );

        $stmt->execute([$studentId]);

        $scores = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (count($scores) < 6) {
            return 'Not enough data';
        }

        $recentAverage = (
            (float) $scores[0] +
            (float) $scores[1] +
            (float) $scores[2]
        ) / 3;

        $previousAverage = (
            (float) $scores[3] +
            (float) $scores[4] +
            (float) $scores[5]
        ) / 3;

        $difference = $recentAverage - $previousAverage;

        if ($difference > 1) {
            return 'Improving';
        }

        if ($difference < -1) {
            return 'Declining';
        }

        return 'Stable';
    }

    // Get student progress and weekly session counts
    public function getStudentProgress(int $tutorId): array
    {
        $stmt = $this->db()->prepare(
            "SELECT
                u.id AS student_id,
                u.name AS student_name,
                COALESCE(sp.language, u.preferred_language) AS language,
                COALESCE(sp.proficiency_level, ts.level) AS level,
                sp.weak_area,

                (
                    SELECT ROUND(AVG(q.score), 2)
                    FROM quiz_results q
                    WHERE q.student_id = u.id
                ) AS quiz_average,

                (
                    SELECT COUNT(*)
                    FROM learning_sessions ls
                    WHERE ls.student_id = u.id
                      AND ls.tutor_id = ts.tutor_id
                      AND ls.status = 'completed'
                      AND ls.session_date >= DATE_SUB(
                            CURDATE(),
                            INTERVAL WEEKDAY(CURDATE()) DAY
                      )
                      AND ls.session_date < DATE_ADD(
                            DATE_SUB(
                                CURDATE(),
                                INTERVAL WEEKDAY(CURDATE()) DAY
                            ),
                            INTERVAL 7 DAY
                      )
                ) AS sessions_this_week,

                (
                    SELECT COALESCE(SUM(sm.occurrence_count), 0)
                    FROM student_mistakes sm
                    WHERE sm.student_id = u.id
                ) AS mistake_occurrences

             FROM tutor_students ts
             INNER JOIN users u ON u.id = ts.student_id

             LEFT JOIN student_progress sp
                ON sp.id = (
                    SELECT sp2.id
                    FROM student_progress sp2
                    WHERE sp2.student_id = u.id
                    ORDER BY sp2.updated_at DESC, sp2.id DESC
                    LIMIT 1
                )

             WHERE ts.tutor_id = ?
               AND u.role = 'student' AND u.status = 'active'
             ORDER BY u.name"
        );

        $stmt->execute([$tutorId]);

        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($students as &$student) {
            $student['trend'] = $this->getStudentTrend(
                (int) $student['student_id']
            );

            $student['needs_practice'] =
                !empty($student['weak_area']) ||
                (int) $student['mistake_occurrences'] >= 3;
        }

        unset($student);

        return $students;
    }

    // Get the complete tutor analytics dashboard
    public function getDashboardData(int $tutorId): array
    {
        $students = $this->getStudents($tutorId);

        $quizScores = $this->getQuizScores($tutorId);

        $weeklyActivity = $this->getWeeklyActivity($tutorId);

        $proficiency = $this->getProficiencyLevels($tutorId);

        $mistakes = $this->getCommonMistakes($tutorId);

        $progress = $this->getStudentProgress($tutorId);

        // Calculate average quiz score
        $stmt = $this->db()->prepare(
            "SELECT ROUND(AVG(q.score), 2)
             FROM quiz_results q
             INNER JOIN tutor_students ts
                ON ts.student_id = q.student_id
             INNER JOIN users u
                ON u.id = ts.student_id
             WHERE ts.tutor_id = ?
               AND u.role = 'student' AND u.status = 'active'"
        );

        $stmt->execute([$tutorId]);

        $averageQuizScore = $stmt->fetchColumn();

        // Count completed sessions this calendar week
        $stmt = $this->db()->prepare(
            "SELECT COUNT(*)
             FROM learning_sessions ls
             JOIN tutor_students ts ON ts.tutor_id=ls.tutor_id AND ts.student_id=ls.student_id
             JOIN users u ON u.id=ts.student_id
             WHERE ls.tutor_id = ? AND u.role='student' AND u.status='active'
               AND ls.status = 'completed'
               AND session_date >= DATE_SUB(
                    CURDATE(),
                    INTERVAL WEEKDAY(CURDATE()) DAY
               )
               AND session_date < DATE_ADD(
                    DATE_SUB(
                        CURDATE(),
                        INTERVAL WEEKDAY(CURDATE()) DAY
                    ),
                    INTERVAL 7 DAY
               )"
        );

        $stmt->execute([$tutorId]);

        $sessionsThisWeek = (int) $stmt->fetchColumn();

        // Count students needing practice using the same rule
        // as the student progress section.
        $studentsNeedingSupport = 0;

        foreach ($progress as $student) {
            if ($student['needs_practice']) {
                $studentsNeedingSupport++;
            }
        }

        return [
            'summary' => [
                'studentsReviewed' => $this->getStudentCount($tutorId),
                'averageQuizScore' => (float) ($averageQuizScore ?? 0),
                'sessionsThisWeek' => $sessionsThisWeek,
                'needSupport' => $studentsNeedingSupport
            ],

            'students' => $students,
            'quizScores' => $quizScores,
            'weeklyActivity' => $weeklyActivity,
            'proficiencyLevels' => $proficiency,
            'commonMistakes' => $mistakes,
            'studentProgress' => $progress
        ];
    }
}
