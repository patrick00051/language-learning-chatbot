CREATE DATABASE IF NOT EXISTS language_learning_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE language_learning_platform;

CREATE TABLE IF NOT EXISTS conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    language VARCHAR(50) NOT NULL DEFAULT 'English',
    title VARCHAR(100) NOT NULL DEFAULT 'New conversation',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

