-- =====================================================
-- DASHBOARD FEATURES DATABASE
-- Run after users.sql in the same database.
-- =====================================================

-- Select the application database before running this script.


-- =====================================================
-- 1. USER STATUS
-- Required for Forum Management
-- =====================================================

SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='users' AND column_name='status'), 'SELECT 1', 'ALTER TABLE users ADD COLUMN status ENUM(''active'',''inactive'') NOT NULL DEFAULT ''active''');
PREPARE tutor_stmt FROM @ddl;
EXECUTE tutor_stmt;
DEALLOCATE PREPARE tutor_stmt;


-- =====================================================
-- 2. CHATBOT SETTINGS
-- Required for Chatbot Settings
-- =====================================================

CREATE TABLE IF NOT EXISTS chatbot_settings (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    settings_json JSON NOT NULL,
    updated_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =====================================================
-- 3. TUTOR-STUDENT ASSIGNMENTS
-- Connects tutors with their assigned students
-- =====================================================

CREATE TABLE IF NOT EXISTS tutor_students (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tutor_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_tutor_student (tutor_id, student_id),

    FOREIGN KEY (tutor_id) REFERENCES users(id)
        ON DELETE CASCADE,

    FOREIGN KEY (student_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =====================================================
-- 4. QUIZ RESULTS
-- Stores student quiz scores
-- =====================================================

CREATE TABLE IF NOT EXISTS quiz_results (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    quiz_title VARCHAR(150) NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (student_id) REFERENCES users(id)
        ON DELETE CASCADE,

    CHECK (score >= 0 AND score <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =====================================================
-- 5. LEARNING SESSIONS
-- Stores completed student sessions
-- =====================================================

CREATE TABLE IF NOT EXISTS learning_sessions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    tutor_id INT UNSIGNED NULL,
    session_date DATETIME NOT NULL,
    status ENUM('scheduled', 'completed', 'cancelled')
        NOT NULL DEFAULT 'scheduled',

    FOREIGN KEY (student_id) REFERENCES users(id)
        ON DELETE CASCADE,

    FOREIGN KEY (tutor_id) REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =====================================================
-- 6. STUDENT MISTAKES
-- Stores common learning mistakes
-- =====================================================

CREATE TABLE IF NOT EXISTS student_mistakes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    language VARCHAR(50) NOT NULL,
    mistake_text VARCHAR(255) NOT NULL,
    occurrence_count INT UNSIGNED NOT NULL DEFAULT 1,
    recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (student_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =====================================================
-- 7. STUDENT PROGRESS
-- Stores proficiency and weak areas
-- =====================================================

CREATE TABLE IF NOT EXISTS student_progress (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    language VARCHAR(50) NOT NULL,
    proficiency_level ENUM(
        'Beginner',
        'Intermediate',
        'Advanced'
    ) NOT NULL DEFAULT 'Beginner',
    weak_area VARCHAR(255) DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY unique_student_language (student_id, language),

    FOREIGN KEY (student_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =====================================================
-- END OF DASHBOARD DATABASE
-- =====================================================
