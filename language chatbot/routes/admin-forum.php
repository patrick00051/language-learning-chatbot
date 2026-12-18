<?php
declare(strict_types=1);

// This file returns a route map, so it can be merged into the shared router like routes/auth.php.
// Ids travel in the query string: admin/forum/rooms?id=5
$users = new User();
$forum = new ForumController(new ForumModeration(), $users);

// Runs $action only for a logged-in admin. The role is read from the database, never from the browser.
$adminOnly = static function (callable $action) use ($users): Closure {
    return static function () use ($users, $action): void {
        $adminId = requireAuth();
        $user = $users->findById($adminId);
        if (!$user) errorResponse(401, 'Please log in first.');
        requireRole($user['role'], ['admin']);
        $action($adminId);
    };
};

return [
    'admin/forum/stats' => [
        'GET' => $adminOnly(static fn() => $forum->stats()),
    ],
    'admin/forum/reports' => [
        'GET' => $adminOnly(static fn() => $forum->reports()),
    ],
    'admin/forum/reports/remove' => [
        'PUT' => $adminOnly(static fn() => $forum->removeReported()),
    ],
    'admin/forum/reports/dismiss' => [
        'PUT' => $adminOnly(static fn() => $forum->dismissReport()),
    ],
    'admin/forum/reports/deactivate' => [
        'PUT' => $adminOnly(static fn(int $adminId) => $forum->deactivateAuthor($adminId)),
    ],
    'admin/forum/messages' => [
        'GET'    => $adminOnly(static fn() => $forum->messages()),
        'DELETE' => $adminOnly(static fn() => $forum->deleteMessage()),
    ],
    'admin/forum/rooms' => [
        'GET'    => $adminOnly(static fn() => $forum->rooms()),
        'POST'   => $adminOnly(static fn() => $forum->createRoom(readJsonBody())),
        'PUT'    => $adminOnly(static fn() => $forum->renameRoom(readJsonBody())),
        'DELETE' => $adminOnly(static fn() => $forum->deleteRoom()),
    ],
];