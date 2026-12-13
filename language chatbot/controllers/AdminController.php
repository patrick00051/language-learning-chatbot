<?php
class AdminController
{
    private const ROLES    = ['student', 'tutor', 'admin'];
    private const STATUSES = ['active', 'inactive'];

    // ===================== DASHBOARD =====================

    // GET /api/admin/dashboard
    public function dashboard(): void
    {
        success((new AnalyticsService())->dashboard());
    }

    // ===================== USER MANAGEMENT =====================

    // GET /api/admin/users?search=&role=&status=&page=&limit=
    public function users(): void
    {
        [$page, $limit, $offset] = paginate(100, 100);
        $search = trim($_GET['search'] ?? '');
        $role   = in_array($_GET['role'] ?? '', self::ROLES, true) ? $_GET['role'] : '';
        $status = in_array($_GET['status'] ?? '', self::STATUSES, true) ? $_GET['status'] : '';

        $users = new User();
        $total = $users->countSearch($search, $role, $status);
        success([
            'users'      => $users->search($search, $role, $status, $limit, $offset),
            'pagination' => ['page' => $page, 'limit' => $limit, 'total' => $total, 'pages' => (int)ceil($total / $limit)],
        ]);
    }

    // POST /api/admin/users   {name, email, role, password?}  (no password -> a temporary one is returned once)
    public function createUser(): void
    {
        $in = input();
        $errors = validate($in, [
            'name'     => 'required|min:2|max:100',
            'email'    => 'required|email|max:150',
            'role'     => 'required|in:' . implode(',', self::ROLES),
            'password' => 'min:6|max:100',
        ]);
        if ($errors) fail('Validation failed.', 422, $errors);

        $password = trim($in['password'] ?? '');
        $temporary = '';
        if ($password === '') {
            $password = $temporary = bin2hex(random_bytes(4));
        }

        $users = new User();
        $id = $users->create(trim($in['name']), strtolower(trim($in['email'])), $password, $in['role']);
        if ($id === 0) fail('This email is already registered.', 409, ['email' => 'This email is already used.']);
        success(['user' => $users->find($id), 'temporary_password' => $temporary], 'User created.', 201);
    }

    // PUT /api/admin/users/{id}   {name, email, role}
    public function updateUser(array $p): void
    {
        $target = $this->targetUser((int)$p['id']);
        $in = input();
        $errors = validate($in, [
            'name'  => 'required|min:2|max:100',
            'email' => 'required|email|max:150',
            'role'  => 'required|in:' . implode(',', self::ROLES),
        ]);
        if ($errors) fail('Validation failed.', 422, $errors);

        $users = new User();
        $email = strtolower(trim($in['email']));
        if ($users->emailTaken($email, (int)$target['id'])) fail('This email is already used.', 409, ['email' => 'This email is already used.']);

        $this->guardAdminChange($target, $in['role'] !== 'admin');
        $users->update((int)$target['id'], trim($in['name']), $email, $in['role']);
        success($users->find((int)$target['id']), 'User updated.');
    }

    // PUT /api/admin/users/{id}/role   {role}
    public function updateRole(array $p): void
    {
        $role = trim(input()['role'] ?? '');
        if (!in_array($role, self::ROLES, true)) fail('Invalid role.', 422);
        $target = $this->targetUser((int)$p['id']);
        $this->guardAdminChange($target, $role !== 'admin');
        (new User())->updateRole((int)$target['id'], $role);
        success((new User())->find((int)$target['id']), 'Role updated.');
    }

    // PUT /api/admin/users/{id}/status   {status: active|inactive}
    public function updateStatus(array $p): void
    {
        $status = trim(input()['status'] ?? '');
        if (!in_array($status, self::STATUSES, true)) fail('Invalid status.', 422);
        $target = $this->targetUser((int)$p['id']);
        $this->guardAdminChange($target, $status === 'inactive');
        (new User())->updateStatus((int)$target['id'], $status);
        success((new User())->find((int)$target['id']), $status === 'inactive' ? 'User deactivated.' : 'User activated.');
    }

    // DELETE /api/admin/users/{id}
    public function deleteUser(array $p): void
    {
        $target = $this->targetUser((int)$p['id']);
        $this->guardAdminChange($target, true);
        (new User())->delete((int)$target['id']);
        success([], 'User deleted.');
    }

    