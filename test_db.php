<?php

require_once __DIR__ . '/config/database.php';

try {
    $db = Database::connection();

    echo "Database connected successfully!";

} catch (PDOException $e) {
    echo "Database connection failed: " . $e->getMessage();
}