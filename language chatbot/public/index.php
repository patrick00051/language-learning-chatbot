<?php
declare(strict_types=1);

ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/php-errors.log');
error_reporting(E_ALL);
ini_set('display_errors', '0');

$root = dirname(__DIR__);

// ===================== CONFIGURATION =====================

require_once $root . '/config/database.php';
require_once $root . '/config/AI.php';
require_once $root . '/config/settings.php';

// ===================== UTILITIES =====================

require_once $root . '/utils/response.php';
require_once $root . '/utils/helpers.php';

// ===================== MIDDLEWARE =====================

require_once $root . '/middleware/authMiddleware.php';
require_once $root . '/middleware/roleMiddleware.php';
require_once $root . '/middleware/validationMiddleware.php';
require_once $root . '/middleware/Auth.php';

// ===================== PREVIEW SETUP =====================

$preview = PHP_SAPI === 'cli-server'
    && getenv('TUTOR_PREVIEW') === '1';

require_once $root . '/models/User.php';
require_once $root . '/controllers/AuthController.php';
require_once $root . '/controllers/ProfileController.php';

// ===================== MODELS, SERVICES AND CONTROLLERS =====================

if (!$preview) {

    // Main project models
    require_once $root . '/models/forumRoom.php';
    require_once $root . '/models/forumMessage.php';
    require_once $root . '/models/forumReport.php';

    require_once $root . '/models/Chatbot.php';
    require_once $root . '/models/Correction.php';
    require_once $root . '/models/ChatbotSettings.php';

    require_once $root . '/models/AdminAnalytics.php';
    require_once $root . '/models/TutorAnalytics.php';
    require_once $root . '/models/ForumModeration.php';

    // Ereny's additional models
    require_once $root . '/models/Language.php';
    require_once $root . '/models/AiQuiz.php';
    require_once $root . '/models/LearningPath.php';
    require_once $root . '/models/Quiz.php';
    require_once $root . '/models/QuizResult.php';
    require_once $root . '/models/Resource.php';

    // Services
    require_once $root . '/services/AnalyticsService.php';
    require_once $root . '/services/AIservices.php';

    // Main and additional controllers
    require_once $root . '/controllers/AdminController.php';
    require_once $root . '/controllers/DiscussionController.php';
    require_once $root . '/controllers/ChatbotController.php';

    require_once $root . '/controllers/AiQuizController.php';
    require_once $root . '/controllers/DashboardController.php';
    require_once $root . '/controllers/LanguageController.php';
    require_once $root . '/controllers/QuizController.php';
    require_once $root . '/controllers/DocumentController.php';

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

    // Redirect to frontend home page
    if ($route === '' && $method === 'GET') {
        header('Location: frontend/Home.html');
        exit;
    }

    // ===================== MAIN ROUTES =====================

    if ($preview) {

        $routes = array_merge(
            require $root . '/routes/auth.php',
            require $root . '/routes/tutor.php'
        );

    } else {

        $routes = array_merge(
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
    }

    // ===================== ERENY API ROUTES =====================

    if (!$preview) {

        $apiRoutes = require $root . '/routes/api.php';

        $apiPath = '/' . trim($route, '/');

        // Also support requests where the rewrite provides the API path.
        if (str_starts_with($apiPath, '/api/')) {

            foreach ($apiRoutes as [$apiMethod, $pattern, $handler]) {

                if ($method !== $apiMethod) {
                    continue;
                }

                $regex = preg_replace(
                    '/\{[a-zA-Z_][a-zA-Z0-9_]*\}/',
                    '([^/]+)',
                    $pattern
                );

                if (!is_string($regex)) {
                    continue;
                }

                if (preg_match('#^' . $regex . '$#', $apiPath, $matches)) {

                    array_shift($matches);

                    if (!is_callable($handler)) {
                        errorResponse(500, 'API handler unavailable.');
                    }

                    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                        requireWriteHeader();
                    }

                    $arguments = array_map('rawurldecode', $matches);

                    $handler(...$arguments);
                    exit;
                }
            }

            errorResponse(404, 'API route not found.');
        }
    }

    // ===================== MAIN ROUTE DISPATCH =====================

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
