
<?php
declare(strict_types=1);

$discussion = new DiscussionController();

return [
    // GET /api/forum/rooms
    'forum/rooms' => [
        'GET' => static fn() => $discussion->rooms(),
    ],

    // GET /api/forum/members
    'forum/members' => [
        'GET' => static fn() => $discussion->members(),
    ],

    // GET /api/forum/rooms/messages?id=1&after_id=0
    // POST /api/forum/rooms/messages?id=1
    'forum/rooms/messages' => [
        'GET' => static fn() => $discussion->messages([
            'id' => $_GET['id'] ?? null
        ]),

        'POST' => static fn() => $discussion->send([
            'id' => $_GET['id'] ?? null
        ]),
    ],

    // POST /api/forum/messages/report?id=1
    'forum/messages/report' => [
        'POST' => static fn() => $discussion->report([
            'id' => $_GET['id'] ?? null
        ]),
    ],
];
