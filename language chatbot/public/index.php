<?php
declare(strict_types=1);

ini_set('display_errors', '0');

$root = dirname(__DIR__);

// Configuration
require_once $root . '/config/database.php';

// Utilities
require_once $root . '/utils/response.php';
require_once $root . '/utils/helpers.php';

// Middleware
require_once $root . '/middleware/authMiddleware.php';
require_once $root . '/middleware/roleMiddleware.php';
require_once $root . '/middleware/validationMiddleware.php';

// Models
require_once $root . '/models/User.php';
require_once $root . '/models/ForumRoom.php';
require_once $root . '/models/ForumMessage.php';
require_once $root . '/models/ForumReport.php';
require_once $root . '/models/Chatbot.php';
require_once $root . '/models/Correction.php';

require_once $root . '/models/ChatbotSettings.php';
require_once $root . '/models/AdminAnalytics.php';
require_once $root . '/models/TutorAnalytics.php';
require_once $root . '/models/ForumModeration.php';

// Controllers
require_once $root . '/controllers/AuthController.php';
require_once $root . '/controllers/ProfileController.php';
require_once $root . '/controllers/AdminController.php';
require_once $root . '/controllers/DiscussionController.php';
require_once $root . '/controllers/ChatbotController.php';

require_once $root . '/controllers/ChatbotSettingsController.php';
require_once $root . '/controllers/AdminAnalyticsController.php';
require_once $root . '/controllers/TutorAnalyticsController.php';
require_once $root . '/controllers/AdminForumController.php';

try {
    $route = $_GET['route'] ?? '';

    if (!is_string($route)) {
        errorResponse(400, 'Invalid route.');
    }

    $route = trim($route, '/');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($route === '' && $method === 'GET') {
        header('Location: frontend/Home.html');
        exit;
    }

    // Load all route maps.
    $routes = array_merge(
        require $root . '/routes/auth.php',
        require $root . '/routes/AdminRoutes.php',
        require $root . '/routes/forum.php',
        require $root . '/routes/chatbot.php',
        require $root . '/routes/chatbot-settings.php',
        require $root . '/routes/admin-analytics.php',
        require $root . '/routes/tutor-analytics.php',
        require $root . '/routes/admin-forum-management.php'
    );

    if (!isset($routes[$route])) {
        errorResponse(404, 'Route not found.');
    }

    if (!isset($routes[$route][$method])) {
        header('Allow: ' . implode(', ', array_keys($routes[$route])));
        errorResponse(405, 'Method not allowed.');
    }

    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        requireWriteHeader();
    }

    $routes[$route][$method]();

} catch (Throwable $e) {
    error_log(get_class($e) . ': ' . $e->getMessage());
    errorResponse(500, 'Server error. Please try again later.');
}
