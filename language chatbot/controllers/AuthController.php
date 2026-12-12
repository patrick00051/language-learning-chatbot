<?php
declare(strict_types=1);

final class AuthController
{
    public function __construct(private User $users) {}

    public function signup(array $data): never
    {
        ValidationMiddleware::enforce(ValidationMiddleware::signup($data));
        $name = ValidationMiddleware::text($data, 'name');
        $email = strtolower(ValidationMiddleware::text($data, 'email'));
        $role = ValidationMiddleware::text($data, 'role');
        if ($this->users->findByEmail($email)) errorResponse(409, 'An account with this email already exists.');
        $hash = password_hash(ValidationMiddleware::password($data), PASSWORD_DEFAULT);
        try {
            $id = $this->users->create($name, $email, $hash, $role);
        } catch (PDOException $e) {
            // The UNIQUE constraint also protects against simultaneous registrations.
            if (isDuplicateKey($e)) errorResponse(409, 'An account with this email already exists.');
            throw $e;
        }
        $user = $this->users->findById($id);
        if (!$user) throw new RuntimeException('Created user could not be loaded.');
        loginSession($id);
        successResponse('Account created successfully.', ['user' => User::publicData($user)], 201);
    }

    public function login(array $data): never
    {
        ValidationMiddleware::enforce(ValidationMiddleware::login($data));
        $email = strtolower(ValidationMiddleware::text($data, 'email'));
        $user = $this->users->findByEmail($email);
        if (!$user || !password_verify(ValidationMiddleware::password($data), $user['password_hash'])) {
            errorResponse(401, 'Invalid email or password.');
        }
        loginSession((int) $user['id']);
        successResponse('Login successful.', ['user' => User::publicData($user)]);
    }

    public function logout(): never
    {
        logoutSession();
        successResponse('Logged out successfully.');
    }
}
