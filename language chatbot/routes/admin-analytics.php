<?php
declare(strict_types=1);

$users = new User();
$analytics = new AdminAnalytics();
$controller = new AdminAnalyticsController($analytics);

return [
    'admin/analytics' => [
        'GET' => static function () use ($users, $controller) {
            $userId = requireAuth();
            $user = $users->findById($userId);

            if (!$user) {
                errorResponse(401, 'User account not found.');
            }

            requireRole($user['role'], ['admin']);

            $range = $_GET['range'] ?? 'week';

            if (!is_string($range)) {
                errorResponse(422, 'Invalid analytics time range.');
            }

            $controller->show($range);
        }
    ]
];
