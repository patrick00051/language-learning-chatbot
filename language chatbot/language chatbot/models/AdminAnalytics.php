<?php
declare(strict_types=1);

final class AdminAnalytics
{
    public function __construct(private ?PDO $pdo = null) {}

    private function db(): PDO
    {
        return $this->pdo ??= Database::connection();
    }

    // Get active students and tutors
    // Active means they performed an activity in the last 30 days.
    public function getOverview(): array
    {
        $stmt = $this->db()->query(
            "SELECT
                u.role,
                COUNT(DISTINCT a.user_id) AS total
             FROM users u
             JOIN (
                SELECT user_id FROM conversations
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)

                UNION

                SELECT user_id FROM forum_messages
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             ) a ON a.user_id = u.id
             WHERE u.role IN ('student', 'tutor')
             GROUP BY u.role"
        );

        $rows = $stmt->fetchAll();

        $overview = [
            'students' => 0,
            'tutors' => 0
        ];

        foreach ($rows as $row) {
            $overview[$row['role'] === 'student' ? 'students' : 'tutors']
                = (int) $row['total'];
        }

        return $overview;
    }

    // Get engagement and learning activity for a time range
    public function getRangeData(string $range): array
    {
        $days = $range === 'week' ? 7 : 28;

        $stmt = $this->db()->prepare(
            "SELECT activity_date, role,
                    COUNT(DISTINCT user_id) AS total,
                    SUM(chatbot) AS chatbot,
                    SUM(forum) AS forum
             FROM (
                SELECT DATE(c.created_at) AS activity_date,
                       c.user_id,
                       u.role,
                       1 AS chatbot,
                       0 AS forum
                FROM conversations c
                JOIN users u ON u.id = c.user_id
                WHERE c.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)

                UNION ALL

                SELECT DATE(m.created_at) AS activity_date,
                       m.user_id,
                       u.role,
                       0 AS chatbot,
                       1 AS forum
                FROM forum_messages m
                JOIN users u ON u.id = m.user_id
                WHERE m.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             ) activities
             WHERE role IN ('student', 'tutor')
             GROUP BY activity_date, role
             ORDER BY activity_date"
        );

        $stmt->execute([$days - 1, $days - 1]);
        $rows = $stmt->fetchAll();

        $labels = [];
        $students = [];
        $tutors = [];
        $activity = [];

        $periods = $range === 'week' ? 7 : 4;

        for ($i = 0; $i < $periods; $i++) {
            if ($range === 'week') {
                $date = date('Y-m-d', strtotime("-" . (6 - $i) . " days"));
                $labels[] = date('D', strtotime($date));
                $start = $date;
                $end = $date;
            } else {
                $start = date('Y-m-d', strtotime("-" . (27 - ($i * 7)) . " days"));
                $end = date('Y-m-d', strtotime("-" . (21 - ($i * 7)) . " days"));
                $labels[] = 'Week ' . ($i + 1);
            }

            $studentCount = 0;
            $tutorCount = 0;
            $chatbotCount = 0;
            $forumCount = 0;

            foreach ($rows as $row) {
                if ($row['activity_date'] < $start ||
                    $row['activity_date'] > $end) {
                    continue;
                }

                if ($row['role'] === 'student') {
                    $studentCount += (int) $row['total'];
                } else {
                    $tutorCount += (int) $row['total'];
                }

                $chatbotCount += (int) $row['chatbot'];
                $forumCount += (int) $row['forum'];
            }

            $students[] = $studentCount;
            $tutors[] = $tutorCount;

            $activity[] = [
                'chatbot' => $chatbotCount,
                'quizzes' => 0,
                'forum' => $forumCount,
                'lessons' => 0
            ];
        }

        return [
            'labels' => $labels,
            'students' => $students,
            'tutors' => $tutors,
            'activity' => $activity
        ];
    }

    // Get quiz performance
    // Real quiz records will be connected when the quiz tables are created.
    public function getQuiz(): array
    {
        return [
            'labels' => [],
            'scores' => [],
            'taken' => []
        ];
    }

    // Get popular languages
    public function getLanguages(): array
    {
        $stmt = $this->db()->query(
            "SELECT preferred_language AS language,
                    COUNT(*) AS learners
             FROM users
             WHERE role = 'student'
             GROUP BY preferred_language
             ORDER BY learners DESC"
        );

        $rows = $stmt->fetchAll();

        return [
            'labels' => array_column($rows, 'language'),
            'learners' => array_map(
                'intval',
                array_column($rows, 'learners')
            )
        ];
    }
}
