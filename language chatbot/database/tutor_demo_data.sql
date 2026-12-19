-- LinguaChat: demo data for the tutor area (assigned students, questions and analytics).
-- Optional. Run once in phpMyAdmin > language_learning > SQL, AFTER users.sql and tutor.sql.
-- Safe to run more than once: rows are only added when they do not exist yet. Nothing is deleted.
-- Change the e-mail below to the tutor account you want to demo with.
SET @tutor_email = 'mina@test.com';
-- (compared with BINARY below so it works whatever the table collation is)

-- 1) Assign every active student to the tutor (with a level and progress)
INSERT IGNORE INTO tutor_students (tutor_id, student_id, level, progress)
SELECT t.id, s.id,
       ELT(1 + MOD(s.id, 3), 'Beginner', 'Intermediate', 'Advanced'),
       20 + MOD(s.id * 23, 70)
FROM users t
JOIN users s ON s.role = 'student' AND s.status = 'active'
WHERE BINARY t.email = BINARY @tutor_email;

-- 2) One sample question from each assigned student (only if none exists yet)
INSERT INTO tutor_posts (enrollment_id, title, message)
SELECT ts.id, 'How do I use the past tense?', 'Can you explain when to use the past simple and give an example?'
FROM tutor_students ts
JOIN users t ON t.id = ts.tutor_id AND BINARY t.email = BINARY @tutor_email
WHERE NOT EXISTS (SELECT 1 FROM tutor_posts p WHERE p.enrollment_id = ts.id);

-- 3) Sample data for Tutor Analytics (progress, sessions, mistakes)
INSERT INTO student_progress (student_id, language, proficiency_level, weak_area)
SELECT s.id, s.preferred_language, 'Beginner', 'Grammar'
FROM users s WHERE s.role = 'student'
AND NOT EXISTS (SELECT 1 FROM student_progress sp WHERE sp.student_id = s.id);

INSERT INTO learning_sessions (student_id, tutor_id, session_date, status)
SELECT ts.student_id, ts.tutor_id, NOW() - INTERVAL MOD(ts.student_id, 5) DAY, 'completed'
FROM tutor_students ts JOIN users t ON t.id = ts.tutor_id AND BINARY t.email = BINARY @tutor_email
WHERE NOT EXISTS (SELECT 1 FROM learning_sessions l WHERE l.student_id = ts.student_id AND l.tutor_id = ts.tutor_id);

INSERT INTO student_mistakes (student_id, language, mistake_text, occurrence_count)
SELECT s.id, s.preferred_language, 'Wrong verb tense', 2
FROM users s WHERE s.role = 'student'
AND NOT EXISTS (SELECT 1 FROM student_mistakes m WHERE m.student_id = s.id);

-- 4) Quiz scores. This uses the quiz_results table from dashboard_database.sql; if your database
--    has the other quiz_results table (from 2_schema.sql) this last statement fails and can be ignored.
INSERT INTO quiz_results (student_id, quiz_title, score)
SELECT s.id, 'Basic Grammar Quiz', 55 + MOD(s.id * 17, 40)
FROM users s WHERE s.role = 'student'
AND NOT EXISTS (SELECT 1 FROM quiz_results q WHERE q.student_id = s.id);
