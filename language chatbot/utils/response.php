<?php
declare(strict_types=1);

function jsonResponse(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

function successResponse(
    string $message,
    array $data = [],
    int $status = 200
): never {
    jsonResponse($status, [
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
}

function errorResponse(
    int $status,
    string $message,
    array $errors = []
): never {
    jsonResponse($status, [
        'success' => false,
        'message' => $message,
        'errors' => $errors
    ]);
}

// Compatibility helper for existing controllers and models.
function sendJson(array $payload, int $status = 200): never
{
    jsonResponse($status, $payload);
}