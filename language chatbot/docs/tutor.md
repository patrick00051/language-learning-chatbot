# Tutor pages

Use the PHP server and database settings in the project README. For a new installation import database/users.sql, select language_learning, then run database/dashboard_database.sql and database/tutor.sql in that order. On an existing main installation back up the selected database and run only the latter two scripts. They do not move data from a separate database. Serve public/ as the document root. No local demo login or sample database is required.

1. Sign up as a tutor or log in to an existing tutor account. On Profile choose Tutor Dashboard.
2. Add a resource, edit it, reload, and check the dashboard count. Delete only the resource created for this check. Resource cards store metadata as in the original form.
3. Students and discussions start empty for a new tutor. To test with two existing **development** accounts, substitute their emails in the example below. Run once in a test database. The tutor view reads the latest student_progress language and proficiency when available. Otherwise it uses users.preferred_language and tutor_students.level. The percentage comes from tutor_students.progress.

```sql
INSERT INTO tutor_students (tutor_id, student_id, level, progress)
SELECT t.id, s.id, 'Beginner', 40
FROM users t CROSS JOIN users s
WHERE t.role = 'tutor' AND t.email = 'teacher@example.com'
  AND s.role = 'student' AND s.email = 'learner@example.com';

INSERT INTO tutor_posts (enrollment_id, title, message)
SELECT e.id, 'How can I improve pronunciation?', 'What should I practice first?'
FROM tutor_students e
JOIN users t ON t.id = e.tutor_id
JOIN users s ON s.id = e.student_id
WHERE t.email = 'teacher@example.com' AND s.email = 'learner@example.com';
```

4. Check the student details and search. Filter the forum by Unanswered, post a reply and reload. The question should now appear under Answered and retain the reply.

The tutor routes use the session, role check, JSON helpers and database connection from main. Student enrollment, progress updates and new student questions require records from the corresponding student or administration workflow. These pages do not create those records or sync discussion rooms from other branches. The old Phase 1 pages under tutor/ remain unchanged.
