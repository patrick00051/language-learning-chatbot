<?php
declare(strict_types=1);

final class ValidationMiddleware
{
    public const LANGUAGES = ['English', 'Spanish', 'French', 'German', 'Arabic'];
    public const GOALS = ['Conversation', 'Grammar', 'Vocabulary', 'Writing'];
    public const SIGNUP_ROLES = ['student', 'tutor'];

    public static function text(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    }

    public static function password(array $data, string $key = 'password'): string
    {
        return is_string($data[$key] ?? null) ? $data[$key] : '';
    }

    public static function validPassword(string $password): bool
    {
        // Match the original six-character minimum; bcrypt accepts up to 72 bytes.
        return preg_match('//u', $password) === 1 && !str_contains($password, "\0")
            && preg_match('/^.{6,}$/us', $password) === 1 && strlen($password) <= 72;
    }

    public static function validName(string $name): bool
    {
        return preg_match('/^[^\p{C}]{1,100}$/u', $name) === 1;
    }

    public static function validEmail(string $email): bool
    {
        return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function signup(array $data): array
    {
        $errors = [];
        if (!self::validName(self::text($data, 'name'))) $errors['name'] = 'Enter a valid name (1-100 characters).';
        if (!self::validEmail(self::text($data, 'email'))) $errors['email'] = 'Enter a valid email.';
        if (!self::validPassword(self::password($data))) $errors['password'] = 'Password must have at least 6 characters and at most 72 bytes.';
        if (self::password($data) !== self::password($data, 'confirmPassword')) $errors['confirmPassword'] = 'Passwords do not match.';
        if (!in_array(self::text($data, 'role'), self::SIGNUP_ROLES, true)) $errors['role'] = 'Choose Student or Tutor.';
        return $errors;
    }

    public static function login(array $data): array
    {
        $errors = [];
        if (!self::validEmail(self::text($data, 'email'))) $errors['email'] = 'Enter a valid email.';
        if (!self::validPassword(self::password($data))) $errors['password'] = 'Enter a valid password.';
        return $errors;
    }

    public static function profile(array $data): array
    {
        $errors = [];
        if (!self::validName(self::text($data, 'name'))) $errors['name'] = 'Enter a valid name (1-100 characters).';
        if (!in_array(self::text($data, 'preferredLanguage'), self::LANGUAGES, true)) $errors['preferredLanguage'] = 'Choose a supported language.';
        if (!in_array(self::text($data, 'learningGoal'), self::GOALS, true)) $errors['learningGoal'] = 'Choose a supported goal.';
        foreach (array_keys($data) as $key) {
            if (!in_array($key, ['name', 'preferredLanguage', 'learningGoal'], true)) {
                $errors['fields'] = 'Only name, preferred language and learning goal may be changed.';
            }
        }
        return $errors;
    }

    public static function enforce(array $errors): void
    {
        if ($errors) errorResponse(422, implode(' ', $errors), $errors);
    }
}
