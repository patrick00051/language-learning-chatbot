
<?php
declare(strict_types=1);

$admin = new AdminController();

return [
    // Dashboard
    'admin/dashboard' => [
        'GET' => static fn() => $admin->dashboard()
    ],

    // User management
    'admin/users' => [
        'GET' => static fn() => $admin->users(),
        'POST' => static fn() => $admin->createUser()
    ],

    // Update user details
    'admin/users/update' => [
        'PUT' => static fn() => $admin->updateUser([
            'id' => $_GET['id'] ?? null
        ])
    ],

    // Update user role
    'admin/users/role' => [
        'PATCH' => static fn() => $admin->updateRole([
            'id' => $_GET['id'] ?? null
        ])
    ],

    // Update user status
    'admin/users/status' => [
        'PATCH' => static fn() => $admin->updateStatus([
            'id' => $_GET['id'] ?? null
        ])
    ],

    // Delete user
    'admin/users/delete' => [
        'DELETE' => static fn() => $admin->deleteUser([
            'id' => $_GET['id'] ?? null
        ])
    ]
];
