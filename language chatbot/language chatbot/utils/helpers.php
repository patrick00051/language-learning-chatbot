<?php
declare(strict_types=1);

function readJsonBody(): array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type !== 'application/json') {
        errorResponse(415, 'Content-Type must be application/json.');
    }
    $raw = file_get_contents('php://input', false, null, 0, 16385);
    if ($raw === false || strlen($raw) > 16384) {
        errorResponse(413, 'Request body is too large.');
    }
    try {
        $decoded = json_decode($raw, false, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        errorResponse(400, 'Invalid JSON.');
    }
    if (!$decoded instanceof stdClass) {
        errorResponse(400, 'Expected a JSON object.');
    }
    return (array) $decoded;
}

// Cross-origin forms cannot set this custom header. Do not enable permissive CORS.
function requireWriteHeader(): void
{
    if (($_SERVER['HTTP_X_LINGUAFLOW_REQUEST'] ?? '') !== '1') {
        errorResponse(403, 'Request security header is missing.');
    }
}

function isDuplicateKey(PDOException $e): bool
{
    return (int) ($e->errorInfo[1] ?? 0) === 1062;
}
