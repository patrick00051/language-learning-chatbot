# Tutor tests — 18 December 2026

Tested the resource update changes on top of tutor-backend 232b8ff with PHP 8.4, MariaDB 11.8 and Chromium. Tests ran locally with disposable data.

## Reproduce the automated checks

Use an isolated local database and the existing users.sql and tutor.sql schema. Check the database selected by users.sql before running it. No new schema is needed for editing. From the PHP project folder, configure the local database connection and run the following in separate terminals.

1. Start the app with `php -S 127.0.0.1:8076 -t public`.
2. Install the test dependency with `python -m pip install playwright` and `python -m playwright install chromium`.
3. Run `python tests/tutor_test.py`. For another local port, set TUTOR_TEST_URL first. The script creates two tutors and one student with random credentials, then deletes those accounts through the authenticated profile API.

| Automated scenario | Expected result | Observed |
|---|---|---|
| New tutor | Zero dashboard counts and empty lists | Pass |
| Create and retrieve | One PDF with the original title | Pass |
| Open, cancel, reopen | Original values remain intact | Pass |
| Blank title | Browser blocks submission | Pass |
| Edit all fields and reload | Same ID, one video, zero PDFs, new values retained | Pass |
| Markup and Arabic text | Literal text displayed without injecting elements | Pass |
| Save unchanged values | Successful response | Pass |
| Wrong method, missing header, student account | 405, 403, 403 respectively | Pass |
| Another tutor updates or deletes | 404 and original data retained | Pass |
| Invalid fields, lengths and IDs | 400 and record unchanged | Pass |
| Cancel deletion, confirm, reload, edit missing ID | Retained, then removed, then 404 | Pass |

## Additional local regression run

These checks used seeded data and a separate local harness. To repeat, use a fresh test database with six enrollments, four resources and four questions, two already answered.

| Scenario | Observed result |
|---|---|
| Sign up and log in through the forms, then open Tutor Dashboard | Passed. Counts 6, 3, 4, 4 |
| Click all navigation and quick links on the four pages | 27 of 27 reached their listed destination |
| Filter by French, search Sara, open all six detail cards | Passed. Two French students and Sara at 75% |
| Add and delete a Spanish resource | Passed. SQL count for that title changed from 1 to 0 |
| Open four discussions, reply to Omar, reload and filter | Passed. Reply persisted in SQL and totals became 3 answered and 1 unanswered |
| Log out and retry dashboard API | Passed. HTTP 401 |

Scope covers the Tutor branch with shared authentication. Combined team deployment and AI generation were outside this run.
