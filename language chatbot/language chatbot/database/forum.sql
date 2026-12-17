CREATE DATABASE IF NOT EXISTS language_learning;
USE language_learning;

CREATE TABLE IF NOT EXISTS forum_rooms (
    iid INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(30) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS forum_messages (
<<<<<<< Updated upstream
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
=======
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id INT UNSIGNED NOT NULL,
>>>>>>> Stashed changes
    user_id INT UNSIGNED NOT NULL,
    body VARCHAR(1000) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (room_id)
        REFERENCES forum_rooms(id)
        ON DELETE CASCADE,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

-- A report keeps a copy of the message, so it is still readable after the message is removed.
CREATE TABLE IF NOT EXISTS forum_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message_id INT UNSIGNED NULL,
    room_name VARCHAR(30) NOT NULL,
    author_id INT UNSIGNED NULL,
    author_name VARCHAR(100) NOT NULL,
    message_text VARCHAR(1000) NOT NULL,
    reason VARCHAR(30) NOT NULL,
    reported_by INT UNSIGNED NULL,
    reporter_name VARCHAR(100) NOT NULL,
    status ENUM('open','removed','dismissed') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (message_id) REFERENCES forum_messages(id) ON DELETE SET NULL,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE SET NULL
);

INSERT IGNORE INTO forum_rooms (name) VALUES ('Grammar'), ('Vocabulary'), ('Tips');

-- Only if your users table already exists with status 'banned':
-- ALTER TABLE users MODIFY status ENUM('active','banned','inactive') NOT NULL DEFAULT 'active';
-- UPDATE users SET status = 'inactive' WHERE status = 'banned';
-- ALTER TABLE users MODIFY status ENUM('active','inactive') NOT NULL DEFAULT 'active';