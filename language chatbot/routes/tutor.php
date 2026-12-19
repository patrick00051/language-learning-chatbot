<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Tutor.php';
require_once __DIR__ . '/../controllers/TutorController.php';

/** Signed-in, active tutor; returns the model bound to that tutor. */
function tutorModel(): LinguaFlow\Tutor
{
    $id = requireAuth();
    $user = (new User())->findById($id);
    if (!$user) errorResponse(401, 'Please sign in again.');
    if (($user['status'] ?? 'active') !== 'active') errorResponse(403, 'Account inactive.');
    requireRole($user['role'], ['tutor']);
    return new LinguaFlow\Tutor(Database::connection(), $id);
}

/** Write input: JSON body, or multipart form data when a file is attached. */
function tutorInput(): array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type !== 'multipart/form-data') return [readJsonBody(), null];
    if (!$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        errorResponse(413, 'The file must be 10 MB or smaller.');
    }
    $input = [];
    foreach (['id', 'title', 'language', 'type', 'level', 'description'] as $key) {
        if (isset($_POST[$key]) && is_string($_POST[$key])) $input[$key] = $_POST[$key];
    }
    if (isset($input['id'])) {
        $input['id'] = preg_match('/^[1-9][0-9]{0,9}$/D', $input['id']) ? (int)$input['id'] : null;
    }
    $file = isset($_FILES['file']) && is_array($_FILES['file']) && !is_array($_FILES['file']['name'] ?? null)
        ? $_FILES['file'] : null;
    return [$input, $file];
}

function tutorRequest(string $action, bool $write = false): never
{
    $controller = new LinguaFlow\TutorController(tutorModel());
    try {
        if ($write) {
            [$input, $file] = tutorInput();
            $data = $controller->write($action, $input, $file);
        } else {
            $data = $controller->read($action);
        }
        successResponse('OK', $data);
    } catch (InvalidArgumentException $e) {
        errorResponse(400, $e->getMessage());
    } catch (OutOfBoundsException $e) {
        errorResponse(404, $e->getMessage());
    }
}

/** Streams a resource file to its owner only. */
function tutorFile(): never
{
    $model = tutorModel();
    $id = $_GET['id'] ?? '';
    $file = is_string($id) && preg_match('/^[1-9][0-9]{0,9}$/D', $id) ? $model->file((int)$id) : null;
    if ($file === null) errorResponse(404, 'File not found.');
    // Drop any stray output from included files so the binary is sent byte-for-byte.
    while (ob_get_level() > 0) ob_end_clean();
    $name = str_replace(['"', '\\'], '', $file['name']);
    header('Content-Type: ' . $file['mime']);
    header('Content-Length: ' . filesize($file['path']));
    header('Content-Disposition: inline; filename="' . preg_replace('/[^\x20-\x7E]/', '_', $name) . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($file['path']);
    exit;
}

return [
    'tutor/dashboard' => ['GET' => static fn() => tutorRequest('dashboard')],
    'tutor/students'  => ['GET' => static fn() => tutorRequest('students')],
    'tutor/resources' => ['GET' => static fn() => tutorRequest('resources')],
    'tutor/forum'     => ['GET' => static fn() => tutorRequest('forum')],
    'tutor/add'       => ['POST' => static fn() => tutorRequest('add', true)],
    // POST is used when a file is attached (PHP only parses multipart uploads on POST).
    'tutor/update'    => ['PUT' => static fn() => tutorRequest('update', true), 'POST' => static fn() => tutorRequest('update', true)],
    'tutor/file'      => ['GET' => static fn() => tutorFile()],
    'tutor/delete'    => ['POST' => static fn() => tutorRequest('delete', true)],
    'tutor/reply'     => ['POST' => static fn() => tutorRequest('reply', true)],
];
