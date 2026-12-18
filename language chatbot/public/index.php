<?php
declare(strict_types=1);

ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/php-errors.log');
error_reporting(E_ALL);
ini_set('display_errors', '0');

$root = dirname(__DIR__);

// ===================== CONFIGURATION =====================

require_once $root . '/config/database.php';

// ===================== UTILITIES =====================

require_once $root . '/utils/response.php';
require_once $root . '/utils/helpers.php';

// ===================== MIDDLEWARE =====================

require_once $root . '/middleware/authMiddleware.php';
require_once $root . '/middleware/roleMiddleware.php';
require_once $root . '/middleware/validationMiddleware.php';

// The local tutor preview uses the same account and tutor routes.
$preview = PHP_SAPI === 'cli-server' && getenv('TUTOR_PREVIEW') === '1';
require_once $root . '/models/User.php';
require_once $root . '/controllers/AuthController.php';
require_once $root . '/controllers/ProfileController.php';

if (!$preview) {
    // ===================== MODELS =====================

    require_once $root . '/models/forumRoom.php';
    require_once $root . '/models/forumMessage.php';
    require_once $root . '/models/forumReport.php';
    require_once $root . '/models/Chatbot.php';
    require_once $root . '/models/Correction.php';

    require_once $root . '/models/ChatbotSettings.php';
    require_once $root . '/models/AdminAnalytics.php';
    require_once $root . '/models/TutorAnalytics.php';
    require_once $root . '/models/ForumModeration.php';

    // ===================== SERVICES =====================

    require_once $root . '/services/AnalyticsService.php';
    require_once $root . '/services/AIservices.php';

    // ===================== CONTROLLERS =====================

    require_once $root . '/controllers/AdminController.php';
    require_once $root . '/controllers/DiscussionController.php';
    require_once $root . '/controllers/ChatbotController.php';

    require_once $root . '/controllers/ChatbotSettingsController.php';
    require_once $root . '/controllers/AdminAnalyticsController.php';
    require_once $root . '/controllers/TutorAnalyticsController.php';
    require_once $root . '/controllers/AdminForumController.php';
}

// ===================== ROUTING =====================

try {
    $route = $_GET['route'] ?? '';

    if (!is_string($route)) {
        errorResponse(400, 'Invalid route.');
    }

    $route = trim($route, '/');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // Redirect to the frontend home page.
    if ($route === '' && $method === 'GET') {
        header('Location: frontend/Home.html');
        exit;
    }

    // Load and combine all route files.
    $routes = $preview ? array_merge(
        require $root . '/routes/auth.php',
        require $root . '/routes/tutor.php'
    ) : array_merge(
        require $root . '/routes/auth.php',
        require $root . '/routes/AdminRoutes.php',
        require $root . '/routes/forum.php',
        require $root . '/routes/chatbot.php',
        require $root . '/routes/chatbot-settings.php',
        require $root . '/routes/admin-analytics.php',
        require $root . '/routes/tutor.php',
        require $root . '/routes/tutor-analytics.php',
        require $root . '/routes/admin-forum-management.php'
    );

    // Check whether the route exists.
    if (!isset($routes[$route])) {
        errorResponse(404, 'Route not found.');
    }

    // Check whether the HTTP method is supported.
    if (!isset($routes[$route][$method])) {
        header('Allow: ' . implode(', ', array_keys($routes[$route])));
        errorResponse(405, 'Method not allowed.');
    }

    // Require the security header for modifying requests.
    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        requireWriteHeader();
    }

    // Execute the requested route.
    $routes[$route][$method]();

} catch (Throwable $e) {
    error_log(get_class($e) . ': ' . $e->getMessage());

    errorResponse(500, 'Server error. Please try again later.');
}
