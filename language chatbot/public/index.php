<?php
declare(strict_types=1);

ini_set('display_errors', '0');
$root = dirname(__DIR__);
require_once $root . '/config/database.php';
require_once $root . '/utils/response.php';
require_once $root . '/utils/helpers.php';
require_once $root . '/middleware/authMiddleware.php';
require_once $root . '/middleware/roleMiddleware.php';
require_once $root . '/middleware/validationMiddleware.php';
require_once $root . '/models/User.php';
require_once $root . '/controllers/AuthController.php';
require_once $root . '/controllers/ProfileController.php';

try {
    $route = $_GET['route'] ?? '';
    if (!is_string($route)) errorResponse(400, 'Invalid route.');
    $route = trim($route, '/');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($route === '' && $method === 'GET') {
        header('Location: frontend/Home.html');
        exit;
    }
    $routes = require $root . '/routes/auth.php';
    // Add the team's other route maps here after agreeing on a shared convention.
    if (!isset($routes[$route])) errorResponse(404, 'Route not found.');
    if (!isset($routes[$route][$method])) {
        header('Allow: ' . implode(', ', array_keys($routes[$route])));
        errorResponse(405, 'Method not allowed.');
    }
    if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) requireWriteHeader();
    $routes[$route][$method]();
} catch (Throwable $e) {
    error_log(get_class($e) . ': ' . $e->getMessage());
    errorResponse(500, 'Server error. Please try again later.');
}
