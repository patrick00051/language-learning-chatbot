<?php
if (PHP_SAPI !== 'cli-server' || getenv('TUTOR_PREVIEW') !== '1') exit;
$uri = parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if ($uri === '/') {header('Location: /frontend/Login.html');exit;}
if ($uri === '/index.php') {
    require dirname(__DIR__).'/language chatbot/public/index.php';
    exit;
}
if (preg_match('~^/frontend/(Home|Login|Signup|Profile|TutorDashboard|TutorResources|TutorStudents|TutorForum)\.html$~D',$uri)) {
    $html=file_get_contents(dirname(__DIR__).'/language chatbot/public'.$uri);
    echo str_replace(['<a href="../tutor/tutor-analytics.html">Analytics</a>','<option value="student">Student</option>'],'',$html);
    exit;
}
if (preg_match('~^/(css|js)/(tutor/)?[a-zA-Z0-9_-]+\.(css|js)$~D',$uri)) return false;
http_response_code(404);
