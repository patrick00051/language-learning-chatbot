<?php
declare(strict_types=1);

// This file returns a route map, so the team can merge it into the shared router.
$users = new User();
$auth = new AuthController($users);
$profile = new ProfileController($users);

return [
    'auth/signup' => ['POST' => static fn() => $auth->signup(readJsonBody())],
    'auth/login' => ['POST' => static fn() => $auth->login(readJsonBody())],
    'auth/logout' => ['POST' => static fn() => $auth->logout()],
    'profile' => [
        'GET' => static fn() => $profile->show(),
        'PUT' => static function () use ($profile) { requireAuth(); $profile->update(readJsonBody()); },
        'DELETE' => static function () use ($profile) { requireAuth(); $profile->delete(readJsonBody()); },
    ],
];
