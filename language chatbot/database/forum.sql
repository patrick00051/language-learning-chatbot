CREATE DATABASE IF NOT EXISTS language_learning;
USE language_learning;

-- Forum rooms
CREATE TABLE IF NOT EXISTS forum_rooms (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(30) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

-- Messages inside forum rooms
CREATE TABLE IF NOT EXISTS forum_messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    room_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    body VARCHAR(1000) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),

    CONSTRAINT fk_forum_messages_room
        FOREIGN KEY (room_id)
        REFERENCES forum_rooms(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_forum_messages_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

-- Reports keep a copy of the message even if the original is removed.
CREATE TABLE IF NOT EXISTS forum_reports (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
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
    PRIMARY KEY (id),

    CONSTRAINT fk_forum_reports_message
        FOREIGN KEY (message_id)
        REFERENCES forum_messages(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_forum_reports_author
        FOREIGN KEY (author_id)
        REFERENCES users(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_forum_reports_reporter
        FOREIGN KEY (reported_by)
        REFERENCES users(id)
        ON DELETE SET NULL

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

-- Create the default forum rooms.
INSERT IGNORE INTO forum_rooms (name)
VALUES ('Grammar'), ('Vocabulary'), ('Tips');

-- Only if your users table already has status 'banned':
-- ALTER TABLE users MODIFY status ENUM('active','banned','inactive') NOT NULL DEFAULT 'active';
-- UPDATE users SET status = 'inactive' WHERE status = 'banned';
-- ALTER TABLE users MODIFY status ENUM('active','inactive') NOT NULL DEFAULT 'active';
