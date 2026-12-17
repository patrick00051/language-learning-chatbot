<?php
declare(strict_types=1);

$users = new User();
$analytics = new TutorAnalytics();
$controller = new TutorAnalyticsController($analytics);

return [
    'tutor/analytics' => [
        'GET' => static function () use ($users, $controller) {
            $userId = requireAuth();
            $user = $users->findById($userId);

            if (!$user) {
                errorResponse(401, 'User account not found.');
            }

            requireRole($user['role'], ['tutor']);

            $controller->show($userId);
        }
    ]
];
