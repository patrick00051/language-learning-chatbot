<?php
$admin = ['auth', 'role:admin'];

// Dashboard
route('GET',    '/api/admin/dashboard',                  'AdminController@dashboard',      $admin);

// User management
route('GET',    '/api/admin/users',                      'AdminController@users',          $admin);
route('POST',   '/api/admin/users',                      'AdminController@createUser',     $admin);
route('PUT',    '/api/admin/users/{id}',                 'AdminController@updateUser',     $admin);
route('PUT',    '/api/admin/users/{id}/role',            'AdminController@updateRole',     $admin);
route('PUT',    '/api/admin/users/{id}/status',          'AdminController@updateStatus',   $admin);
route('DELETE', '/api/admin/users/{id}',                 'AdminController@deleteUser',     $admin);