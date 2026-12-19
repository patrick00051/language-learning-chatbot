
<?php

// ===== USER =====

// The login part must save the user after a successful login:
// $_SESSION["user"] = [
//     "id" => 5,
//     "name" => "Sara",
//     "role" => "student"
// ];

function getUser()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    return $_SESSION["user"] ?? null;
}


// ===== LOGOUT =====

function logout()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    unset($_SESSION["user"]);
}


// ===== ROLE AUTHENTICATION =====

// Accepts either:
// requireRole("student");
// requireRole(["student", "tutor"]);

function requireRole($allowedRoles)
{
    $user = getUser();

    // Convert a single role into an array.
    if (is_string($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }

    if (!is_array($allowedRoles) || empty($allowedRoles)) {
        sendJson(["error" => "Invalid role configuration."], 500);
    }

    $allowedRoles = array_values($allowedRoles);

    // Check the current logged-in user's role.
    $allowed = $user
        && isset($user["role"])
        && in_array($user["role"], $allowedRoles, true);

    if ($allowed) {
        return $user;
    }

    // Development mode authentication.
    if (
        defined("DEV_MODE")
        && DEV_MODE
        && defined("DEV_USERS")
    ) {
        $devRole = $allowedRoles[0];

        if (isset(DEV_USERS[$devRole])) {
            $user = DEV_USERS[$devRole];
            $_SESSION["user"] = $user;

            return $user;
        }
    }

    // Access denied.
    if ($user) {
        sendJson(["error" => "You are not allowed to do this."], 403);
    }

    sendJson(["error" => "Please log in."], 401);
}
