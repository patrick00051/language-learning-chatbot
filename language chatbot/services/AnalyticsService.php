
<?php
declare(strict_types=1);

final class AnalyticsService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function dashboard(): array
    {
        // ===================== STATISTICS =====================

        $stmt = $this->db->query("
            SELECT
                COUNT(*) AS total_users,
                SUM(role = 'student' AND status = 'active') AS active_students,
                SUM(role = 'tutor') AS tutors
            FROM users
        ");

        $stats = $stmt->fetch();

        $stmt = $this->db->query("
            SELECT COUNT(*)
            FROM conversations
            WHERE created_at >= NOW() - INTERVAL 7 DAY
        ");

        $conversationsWeek = (int) $stmt->fetchColumn();

        // ===================== USERS BY ROLE =====================

        $roles = [
            'student' => 0,
            'tutor' => 0,
            'admin' => 0
        ];

        $stmt = $this->db->query("
            SELECT role, COUNT(*) AS total
            FROM users
            GROUP BY role
        ");

        foreach ($stmt->fetchAll() as $row) {
            $roles[$row['role']] = (int) $row['total'];
        }

        // ===================== CONVERSATIONS CHART =====================

        $labels = [];
        $chats = [];
        $dailyCounts = [];

        // Prepare the last seven calendar days.
        for ($i = 6; $i >= 0; $i--) {
            $date = new DateTimeImmutable("-$i days");
            $key = $date->format('Y-m-d');

            $labels[] = $date->format('M j');
            $chats[] = 0;
            $dailyCounts[$key] = count($dailyCounts);
        }

        $stmt = $this->db->query("
            SELECT
                DATE(created_at) AS conversation_date,
                COUNT(*) AS total
            FROM conversations
            WHERE created_at >= CURDATE() - INTERVAL 6 DAY
              AND created_at < CURDATE() + INTERVAL 1 DAY
            GROUP BY DATE(created_at)
        ");

        $results = $stmt->fetchAll();

        $counts = [];

        foreach ($results as $row) {
            $counts[$row['conversation_date']] = (int) $row['total'];
        }

        $chats = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = new DateTimeImmutable("-$i days");
            $key = $date->format('Y-m-d');

            $chats[] = $counts[$key] ?? 0;
        }

        // ===================== RECENT ACTIVITY =====================

       $stmt = $this->db->query("
    SELECT activity_text
    FROM (
        SELECT
            created_at AS activity_time,
            CONCAT(
                'New user registered: ',
                CONVERT(name USING utf8mb4) COLLATE utf8mb4_unicode_ci
            ) AS activity_text
        FROM users

        UNION ALL

        SELECT
            created_at AS activity_time,
            CONCAT(
                'New conversation created: ',
                CONVERT(title USING utf8mb4) COLLATE utf8mb4_unicode_ci
            ) AS activity_text
        FROM conversations
    ) AS activities
    ORDER BY activity_time DESC
    LIMIT 10
");

        $activity = array_column(
            $stmt->fetchAll(),
            'activity_text'
        );

        // ===================== FINAL RESPONSE =====================

        return [
            'stats' => [
                'total_users' => (int) ($stats['total_users'] ?? 0),
                'active_students' => (int) ($stats['active_students'] ?? 0),
                'tutors' => (int) ($stats['tutors'] ?? 0),
                'conversations_week' => $conversationsWeek
            ],

            'activity' => $activity,

            'chart' => [
                'labels' => $labels,
                'chats' => $chats
            ],

            'roles' => $roles
        ];
    }
}
