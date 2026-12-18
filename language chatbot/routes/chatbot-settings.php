<?php
declare(strict_types=1);

$users = new User();
$settings = new ChatbotSettings();
$controller = new ChatbotSettingsController($settings);

return [
    'admin/chatbot-settings' => [
        'GET' => static function () use ($users, $controller) {
            $userId = requireAuth();
            $user = $users->findById($userId);

            if (!$user) {
                errorResponse(401, 'User account not found.');
            }

            requireRole($user['role'], ['admin']);

            $controller->show();
        },

        'PUT' => static function () use ($users, $controller) {
            $userId = requireAuth();
            $user = $users->findById($userId);

            if (!$user) {
                errorResponse(401, 'User account not found.');
            }

            requireRole($user['role'], ['admin']);

            $controller->update(readJsonBody());
        }
    ]
];
