-- Standalone development schema. Merge into the team's SQL after agreeing on user IDs and fields.
CREATE DATABASE IF NOT EXISTS language_learning_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE language_learning_platform;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'tutor', 'admin') NOT NULL DEFAULT 'student',
    preferred_language VARCHAR(50) NOT NULL DEFAULT 'English',
    learning_goal VARCHAR(50) NOT NULL DEFAULT 'Conversation',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
