<?php
declare(strict_types=1);

final class AdminController
{
    private const ROLES = ['student', 'tutor', 'admin'];
    private const STATUSES = ['active', 'inactive'];

    // ===================== AUTHORIZATION =====================

    private function currentAdmin(): array
    {
        $userId = requireAuth();
        $users = new User();
        $admin = $users->findById($userId);

        if (!$admin) {
            logoutSession();
            errorResponse(401, 'Account no longer exists.');
        }

        requireRole($admin['role'], ['admin']);

        if (($admin['status'] ?? 'active') !== 'active') {
            logoutSession();
            errorResponse(403, 'Your account is inactive.');
        }

        return $admin;
    }

    private function targetUser(int $id): array
    {
        if ($id < 1) {
            errorResponse(400, 'Invalid user ID.');
        }

        $user = (new User())->findById($id);

        if (!$user) {
            errorResponse(404, 'User not found.');
        }

        return $user;
    }

    private function guardAdminChange(array $target, bool $removingAdmin): void
    {
        if (!$removingAdmin || $target['role'] !== 'admin') {
            return;
        }

        $admin = $this->currentAdmin();

        if ((int) $target['id'] === (int) $admin['id']) {
            errorResponse(403, 'You cannot remove or deactivate your own admin account.');
        }

        if ((new User())->countOtherAdmins((int) $target['id']) < 1) {
            errorResponse(409, 'You cannot remove the last active administrator.');
        }
    }

    private function readId(array $params): int
    {
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            errorResponse(400, 'Invalid user ID.');
        }

        return $id;
    }

    // ===================== VALIDATION =====================

    private function validateUser(array $data, bool $checkPassword): array
    {
        $errors = [];

        $name = ValidationMiddleware::text($data, 'name');
        $email = strtolower(ValidationMiddleware::text($data, 'email'));
        $role = ValidationMiddleware::text($data, 'role');

        if (
            strlen($name) < 2 ||
            !ValidationMiddleware::validName($name)
        ) {
            $errors['name'] = 'Name must contain 2 to 100 valid characters.';
        }

        if (!ValidationMiddleware::validEmail($email)) {
            $errors['email'] = 'Enter a valid email address.';
        }

        if (!in_array($role, self::ROLES, true)) {
            $errors['role'] = 'Choose a valid role.';
        }

        if ($checkPassword) {
            $password = ValidationMiddleware::password($data);

            if (
                $password !== '' &&
                !ValidationMiddleware::validPassword($password)
            ) {
                $errors['password'] = 'Password must contain at least 6 characters and at most 72 bytes.';
            }
        }

        return $errors;
    }

    // ===================== DASHBOARD =====================

    // GET /api/admin/dashboard
    public function dashboard(): never
    {
        $this->currentAdmin();

        successResponse(
            'Dashboard analytics loaded.',
            (new AnalyticsService())->dashboard()
        );
    }

    // ===================== USER LIST =====================

    // GET /api/admin/users
    public function users(): never
    {
        $this->currentAdmin();

        $search = $_GET['search'] ?? '';
        $role = $_GET['role'] ?? '';
        $status = $_GET['status'] ?? '';

        if (!is_string($search) || !is_string($role) || !is_string($status)) {
            errorResponse(400, 'Invalid search or filter parameters.');
        }

        $search = trim($search);
        $role = in_array($role, self::ROLES, true) ? $role : '';
        $status = in_array($status, self::STATUSES, true) ? $status : '';

        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $limit = filter_var($_GET['limit'] ?? 10, FILTER_VALIDATE_INT);

        $page = ($page !== false && $page > 0) ? $page : 1;
        $limit = ($limit !== false && $limit > 0) ? min($limit, 100) : 10;

        $offset = ($page - 1) * $limit;

        $users = new User();
        $total = $users->countSearch($search, $role, $status);

        successResponse('Users loaded successfully.', [
            'users' => $users->search($search, $role, $status, $limit, $offset),
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => (int) ceil($total / $limit)
            ]
        ]);
    }

    // ===================== CREATE USER =====================

    // POST /api/admin/users
    public function createUser(): never
    {
        $this->currentAdmin();

        $data = readJsonBody();

        ValidationMiddleware::enforce(
            $this->validateUser($data, true)
        );

        $name = ValidationMiddleware::text($data, 'name');
        $email = strtolower(ValidationMiddleware::text($data, 'email'));
        $role = ValidationMiddleware::text($data, 'role');
        $password = ValidationMiddleware::password($data);

        $temporaryPassword = '';

        if ($password === '') {
            $password = bin2hex(random_bytes(4));
            $temporaryPassword = $password;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        if ($hash === false) {
            throw new RuntimeException('Password hashing failed.');
        }

        $users = new User();

        try {
            $id = $users->create($name, $email, $hash, $role);
        } catch (PDOException $e) {
            if (isDuplicateKey($e)) {
                errorResponse(409, 'This email is already registered.', [
                    'email' => 'This email is already used.'
                ]);
            }

            throw $e;
        }

        $created = $users->findById($id);

        if (!$created) {
            throw new RuntimeException('Created user could not be loaded.');
        }

        $response = [
            'user' => User::publicData($created)
        ];

        if ($temporaryPassword !== '') {
            $response['temporary_password'] = $temporaryPassword;
        }

        successResponse('User created successfully.', $response, 201);
    }

    // ===================== UPDATE USER =====================

    // PUT /api/admin/users/{id}
    public function updateUser(array $params): never
    {
        $this->currentAdmin();

        $id = $this->readId($params);
        $target = $this->targetUser($id);
        $data = readJsonBody();

        ValidationMiddleware::enforce(
            $this->validateUser($data, false)
        );

        $name = ValidationMiddleware::text($data, 'name');
        $email = strtolower(ValidationMiddleware::text($data, 'email'));
        $role = ValidationMiddleware::text($data, 'role');
         $preferredLanguage = ValidationMiddleware::text($data, 'preferredLanguage');
$learningGoal = ValidationMiddleware::text($data, 'learningGoal');

        $users = new User();

        if ($users->emailTaken($email, $id)) {
            errorResponse(409, 'This email is already used.', [
                'email' => 'This email is already used.'
            ]);
        }

        $this->guardAdminChange($target, $role !== 'admin');

        try {
            $users->update(
    $id,
    $name,
    $email,
    $role,
    $preferredLanguage,
    $learningGoal
);
        } catch (PDOException $e) {
            if (isDuplicateKey($e)) {
                errorResponse(409, 'This email is already used.');
            }

            throw $e;
        }

        $updated = $users->findById($id);

        successResponse('User updated successfully.', [
            'user' => User::publicData($updated)
        ]);
    }

    // ===================== UPDATE ROLE =====================

    // PATCH /api/admin/users/{id}/role
    public function updateRole(array $params): never
    {
        $this->currentAdmin();

        $id = $this->readId($params);
        $data = readJsonBody();
        $role = ValidationMiddleware::text($data, 'role');
       

        if (!in_array($role, self::ROLES, true)) {
            errorResponse(422, 'Invalid role.');
        }

        $target = $this->targetUser($id);

        $this->guardAdminChange($target, $role !== 'admin');

        $users = new User();
        $users->updateRole($id, $role);

        $updated = $users->findById($id);

        successResponse('Role updated successfully.', [
            'user' => User::publicData($updated)
        ]);
    }

    // ===================== UPDATE STATUS =====================

    // PATCH /api/admin/users/{id}/status
    public function updateStatus(array $params): never
    {
        $this->currentAdmin();

        $id = $this->readId($params);
        $data = readJsonBody();
        $status = ValidationMiddleware::text($data, 'status');

        if (!in_array($status, self::STATUSES, true)) {
            errorResponse(422, 'Invalid status.');
        }

        $target = $this->targetUser($id);

        $this->guardAdminChange($target, $status === 'inactive');

        $users = new User();
        $users->updateStatus($id, $status);

        $updated = $users->findById($id);

        $message = $status === 'inactive'
            ? 'User deactivated successfully.'
            : 'User activated successfully.';

        successResponse($message, [
            'user' => User::publicData($updated)
        ]);
    }

    // ===================== DELETE USER =====================

    // DELETE /api/admin/users/{id}
    public function deleteUser(array $params): never
    {
        $this->currentAdmin();

        $id = $this->readId($params);
        $target = $this->targetUser($id);

        $this->guardAdminChange($target, true);

        try {
            if (!(new User())->delete($id)) {
                errorResponse(404, 'User not found.');
            }
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
                errorResponse(409, 'This user has related records and cannot be deleted.');
            }

            throw $e;
        }

        successResponse('User deleted successfully.');
    }
}
