<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Tutor.php';
require_once __DIR__ . '/../controllers/TutorController.php';

function tutorRequest(string $action, bool $write = false): never
{
    $id = requireAuth();
    $user = (new User())->findById($id);
    if (!$user) errorResponse(401, 'Please sign in again.');
    if (($user['status'] ?? 'active') !== 'active') errorResponse(403, 'Account inactive.');
    requireRole($user['role'], ['tutor']);
    $controller = new LinguaFlow\TutorController(new LinguaFlow\Tutor(Database::connection(), $id));
    try {
        $data = $write ? $controller->write($action, readJsonBody()) : $controller->read($action);
        successResponse('OK', $data);
    } catch (InvalidArgumentException $e) {
        errorResponse(400, $e->getMessage());
    } catch (OutOfBoundsException $e) {
        errorResponse(404, $e->getMessage());
    }
}

return [
    'tutor/dashboard' => ['GET' => static fn() => tutorRequest('dashboard')],
    'tutor/students'  => ['GET' => static fn() => tutorRequest('students')],
    'tutor/resources' => ['GET' => static fn() => tutorRequest('resources')],
    'tutor/forum'     => ['GET' => static fn() => tutorRequest('forum')],
    'tutor/add'       => ['POST' => static fn() => tutorRequest('add', true)],
    'tutor/update'    => ['PUT' => static fn() => tutorRequest('update', true)],
    'tutor/delete'    => ['POST' => static fn() => tutorRequest('delete', true)],
    'tutor/reply'     => ['POST' => static fn() => tutorRequest('reply', true)],
];
