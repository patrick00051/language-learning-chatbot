<?php
declare(strict_types=1);

// Pass a role read from the database, never a role received from the browser.
function requireRole(string $actualRole, array $allowedRoles): void
{
    if (!in_array($actualRole, $allowedRoles, true)) errorResponse(403, 'Access denied for this role.');
}
