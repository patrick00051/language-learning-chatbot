-- Run after dashboard_database.sql in the same database. Existing enrollments are retained.
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='tutor_students' AND column_name='level'), 'SELECT 1', 'ALTER TABLE tutor_students ADD COLUMN level VARCHAR(30) NOT NULL DEFAULT ''Beginner''');
PREPARE tutor_stmt FROM @ddl;
EXECUTE tutor_stmt;
DEALLOCATE PREPARE tutor_stmt;
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='tutor_students' AND column_name='progress'), 'SELECT 1', 'ALTER TABLE tutor_students ADD COLUMN progress INT NOT NULL DEFAULT 0 CHECK (progress BETWEEN 0 AND 100)');
PREPARE tutor_stmt FROM @ddl;
EXECUTE tutor_stmt;
DEALLOCATE PREPARE tutor_stmt;

CREATE TABLE IF NOT EXISTS tutor_resources (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 tutor_id INT UNSIGNED NOT NULL,
 title VARCHAR(180) NOT NULL,
 language VARCHAR(50) NOT NULL,
 type VARCHAR(30) NOT NULL,
 level VARCHAR(30) NOT NULL,
 description TEXT NOT NULL,
 FOREIGN KEY (tutor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tutor_posts (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 enrollment_id INT UNSIGNED NOT NULL,
 title VARCHAR(220) NOT NULL,
 message TEXT NOT NULL,
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(enrollment_id) REFERENCES tutor_students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tutor_comments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 post_id INT UNSIGNED NOT NULL,
 body TEXT NOT NULL,
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(post_id) REFERENCES tutor_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Attached files for PDF and Exercise resources (stored in storage/tutor_resources, served only to the owner).
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='tutor_resources' AND column_name='file_name'), 'SELECT 1', 'ALTER TABLE tutor_resources ADD COLUMN file_name VARCHAR(64) NULL, ADD COLUMN file_type VARCHAR(50) NULL, ADD COLUMN original_name VARCHAR(255) NULL');
PREPARE tutor_stmt FROM @ddl;
EXECUTE tutor_stmt;
DEALLOCATE PREPARE tutor_stmt;
