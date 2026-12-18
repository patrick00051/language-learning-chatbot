<?php
declare(strict_types=1);

$users = new User();
$forum = new ForumModeration();
$controller = new AdminForumController($forum);

// Check that the logged-in user is an admin
$checkAdmin = static function () use ($users): void {
    $userId = requireAuth();
    $user = $users->findById($userId);

    if (!$user) {
        errorResponse(401, 'User account not found.');
    }

    requireRole($user['role'], ['admin']);
};

return [
    // Load forum dashboard
    'admin/forum' => [
        'GET' => static function () use ($checkAdmin, $controller) {
            $checkAdmin();
            $controller->show();
        }
    ],

    // Load and filter reports
    'admin/forum/reports' => [
        'GET' => static function () use ($checkAdmin, $controller) {
            $checkAdmin();

            $status = $_GET['status'] ?? '';

            if (!is_string($status)) {
                errorResponse(422, 'Invalid report status.');
            }

            $controller->getReports($status);
        },

        'PUT' => static function () use ($checkAdmin, $controller) {
            $checkAdmin();

            $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                errorResponse(422, 'Invalid report ID.');
            }

            $controller->updateReport($id, readJsonBody());
        }
    ],

    // Deactivate a reported message author
    'admin/forum/deactivate-user' => [
        'PUT' => static function () use ($checkAdmin, $controller) {
            $checkAdmin();

            $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                errorResponse(422, 'Invalid report ID.');
            }

            $controller->deactivateUser($id);
        }
    ],

    // Search and view forum messages
    'admin/forum/messages' => [
        'GET' => static function () use ($checkAdmin, $controller) {
            $checkAdmin();
            $controller->getMessages($_GET);
        },

        'DELETE' => static function () use ($checkAdmin, $controller) {
            $checkAdmin();

            $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                errorResponse(422, 'Invalid message ID.');
            }

            $controller->deleteMessage($id);
        }
    ],

    // Create discussion group
    'admin/forum/rooms' => [
        'POST' => static function () use ($checkAdmin, $controller) {
            $checkAdmin();
            $controller->createRoom(readJsonBody());
        }
    ],

    // Rename or delete discussion group
    'admin/forum/room' => [
        'PUT' => static function () use ($checkAdmin, $controller) {
            $checkAdmin();

            $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                errorResponse(422, 'Invalid group ID.');
            }

            $controller->renameRoom($id, readJsonBody());
        },

        'DELETE' => static function () use ($checkAdmin, $controller) {
            $checkAdmin();

            $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                errorResponse(422, 'Invalid group ID.');
            }

            $controller->deleteRoom($id);
        }
    ]
];
