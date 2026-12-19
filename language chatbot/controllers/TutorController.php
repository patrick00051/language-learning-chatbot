<?php
declare(strict_types=1);

namespace LinguaFlow;

use InvalidArgumentException;
use OutOfBoundsException;
use ValidationMiddleware;

final class TutorController
{
    private const TYPES = ['PDF', 'Video', 'Exercise'];
    private const LEVELS = ['Beginner', 'Intermediate', 'Advanced'];
    // Accepted uploads per resource type (MIME => stored extension). Video resources take no file.
    private const FILE_TYPES = [
        'PDF' => ['application/pdf' => 'pdf'],
        'Exercise' => ['application/pdf' => 'pdf', 'image/png' => 'png', 'image/jpeg' => 'jpg'],
    ];
    public const MAX_FILE_BYTES = 10 * 1024 * 1024;

    public function __construct(private Tutor $model) {}

    private function field(array $input, string $key, int $limit, array $allowed = []): string
    {
        $raw = array_key_exists($key, $input) ? $input[$key] : '';
        if (!is_string($raw) || str_contains($raw, "\0")) {
            throw new InvalidArgumentException("Invalid $key.");
        }
        $value = preg_replace('/^\s+|\s+$/u', '', $raw);
        if ($value === null || ($key !== 'description' && $value === '')) {
            throw new InvalidArgumentException("Please enter a valid $key.");
        }
        if (!preg_match('/^.{0,' . $limit . '}$/usD', $value)) {
            throw new InvalidArgumentException("Maximum length for $key is $limit characters.");
        }
        if ($allowed && !in_array($value, $allowed, true)) {
            throw new InvalidArgumentException("Invalid $key selection.");
        }
        return $value;
    }

    // The same rules apply to creating and replacing a resource.
    private function resourceFields(array $input): array
    {
        return [
            $this->field($input, 'title', 180),
            $this->field($input, 'language', 50, ValidationMiddleware::LANGUAGES),
            $this->field($input, 'type', 30, self::TYPES),
            $this->field($input, 'level', 30, self::LEVELS),
            $this->field($input, 'description', 2000),
        ];
    }

    public function read(string $action): array
    {
        return match ($action) {
            'dashboard' => $this->model->dashboard(),
            'students' => $this->model->students(),
            'resources' => $this->model->resources(),
            'forum' => $this->model->forum(),
            default => throw new InvalidArgumentException('Unknown page.'),
        };
    }

    /** Validates an uploaded file ($_FILES entry) for the given resource type; null when none was sent. */
    private function upload(?array $file, string $type): ?array
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if (!isset(self::FILE_TYPES[$type])) {
            throw new InvalidArgumentException('Video resources do not take a file.');
        }
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || (int)($file['size'] ?? 0) > self::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('The file must be 10 MB or smaller.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException('The file could not be uploaded. Please try again.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        $allowed = self::FILE_TYPES[$type];
        if (!isset($allowed[$mime])
            || ($mime === 'application/pdf' && file_get_contents($file['tmp_name'], false, null, 0, 5) !== '%PDF-')
            || ($mime !== 'application/pdf' && @getimagesize($file['tmp_name']) === false)) {
            throw new InvalidArgumentException($type === 'PDF'
                ? 'Please attach a PDF file.' : 'Please attach a PDF, PNG or JPG file.');
        }
        $name = preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '', basename((string)($file['name'] ?? 'file'))) ?? '';
        $name = mb_substr($name !== '' ? $name : 'file.' . $allowed[$mime], 0, 200);
        return ['tmp' => $file['tmp_name'], 'mime' => $mime, 'ext' => $allowed[$mime], 'name' => $name];
    }

    public function write(string $action, array $input, ?array $file = null): array
    {
        if ($action === 'add') {
            $fields = $this->resourceFields($input);
            $upload = $this->upload($file, $fields[2]);
            if ($upload === null && isset(self::FILE_TYPES[$fields[2]])) {
                throw new InvalidArgumentException($fields[2] === 'PDF'
                    ? 'Please attach a PDF file.' : 'Please attach a PDF, PNG or JPG file.');
            }
            $this->model->add($fields, $upload);
            return $this->model->resources();
        }

        $id = $input['id'] ?? null;
        if (!is_int($id) || $id < 1 || $id > 4294967295) {
            throw new InvalidArgumentException('Invalid ID.');
        }
        if ($action === 'update') {
            $fields = $this->resourceFields($input);
            $type = $fields[2];
            $upload = $this->upload($file, $type);
            if (!$this->model->owns($id)) {
                throw new OutOfBoundsException('Record unavailable.');
            }
            // Without a new upload, keep the current file only if it is still valid for the (possibly new) type.
            $current = $this->model->fileType($id);
            if ($upload === null && isset(self::FILE_TYPES[$type])
                && ($current === null || !isset(self::FILE_TYPES[$type][$current]))) {
                throw new InvalidArgumentException($type === 'PDF'
                    ? 'Please attach a PDF file.' : 'Please attach a PDF, PNG or JPG file.');
            }
            if (!$this->model->update($id, $fields, $upload, !isset(self::FILE_TYPES[$type]))) {
                throw new OutOfBoundsException('Record unavailable.');
            }
            return $this->model->resources();
        }
        $ok = match ($action) {
            'delete' => $this->model->delete($id),
            'reply' => $this->model->reply($id, $this->field($input, 'text', 3000)),
            default => throw new InvalidArgumentException('Unknown operation.'),
        };
        if (!$ok) throw new OutOfBoundsException('Record unavailable.');
        return $action === 'reply' ? $this->model->forum() : $this->model->resources();
    }
}
