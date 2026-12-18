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

    public function write(string $action, array $input): array
    {
        if ($action === 'add') {
            $this->model->add($this->resourceFields($input));
            return $this->model->resources();
        }

        $id = $input['id'] ?? null;
        if (!is_int($id) || $id < 1 || $id > 4294967295) {
            throw new InvalidArgumentException('Invalid ID.');
        }
        $ok = match ($action) {
            'update' => $this->model->update($id, $this->resourceFields($input)),
            'delete' => $this->model->delete($id),
            'reply' => $this->model->reply($id, $this->field($input, 'text', 3000)),
            default => throw new InvalidArgumentException('Unknown operation.'),
        };
        if (!$ok) throw new OutOfBoundsException('Record unavailable.');
        return $action === 'reply' ? $this->model->forum() : $this->model->resources();
    }
}
