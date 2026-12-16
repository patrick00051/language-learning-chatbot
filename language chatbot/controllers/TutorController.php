<?php
namespace LinguaFlow;

final class TutorController {
    public function __construct(private Tutor $model) {}

    private function field(array $input, string $key, int $limit, array $allowed=[]): string {
        $value = $input[$key] ?? '';
        if (!is_string($value)) throw new \InvalidArgumentException("Invalid $key");
        $value = trim($value);
        if (($value === '' && $key !== 'description') ||
            !preg_match('/^.{0,'.$limit.'}$/usD', $value) ||
            ($allowed && !in_array($value, $allowed, true))) {
            throw new \InvalidArgumentException("Invalid $key (maximum $limit characters)");
        }
        return $value;
    }

    public function read(string $action): array {
        return match ($action) {
            'dashboard' => $this->model->dashboard(),
            'students' => $this->model->students(),
            'resources' => $this->model->resources(),
            'forum' => $this->model->forum(),
            default => throw new \InvalidArgumentException('Unknown page')
        };
    }

    public function write(string $action, array $input): array {
        if ($action === 'add') {
            $this->model->add([
                $this->field($input,'title',180),
                $this->field($input,'language',50,\ValidationMiddleware::LANGUAGES),
                $this->field($input,'type',30,['PDF','Video','Exercise']),
                $this->field($input,'level',30,['Beginner','Intermediate','Advanced']),
                $this->field($input,'description',2000)
            ]);
            return $this->model->resources();
        }
        $id = $input['id'] ?? null;
        if (!is_int($id) || $id < 1) throw new \InvalidArgumentException('Invalid ID');
        $ok = match ($action) {
            'delete' => $this->model->delete($id),
            'reply' => $this->model->reply($id,$this->field($input,'text',3000)),
            default => throw new \InvalidArgumentException('Unknown operation')
        };
        if (!$ok) throw new \OutOfBoundsException('Record unavailable');
        return $action === 'reply' ? $this->model->forum() : $this->model->resources();
    }
}
