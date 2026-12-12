# LinguaFlow — Home, Authentication & Profile

## 1. Scope and source audit

This is a standalone PHP/MySQL implementation for the member responsible for the supplied frontend ZIP. It is not the team's entire platform.

| Original file | Finding | New location |
|---|---|---|
| index.html | Home is static; three repeated HTML documents and literal Markdown fences | public/frontend/Home.html |
| login.html | Empty (0 bytes) | public/frontend/Login.html (new, same visual style) |
| signup.html | Name, email, password, confirmation, student/tutor role; literal fences | public/frontend/Signup.html |
| profile.html | Editable name/language/goal; read-only email/role; literal fences | public/frontend/Profile.html |
| css/style.css | Existing styling | public/css/style.css (preserved with small additions) |
| js/script.js | Demo localStorage authentication including plaintext passwords; literal Markdown fences | public/js/main.js, auth.js, profile.js (replaced) |

Home's chat preview, languages and feature cards are marketing content, not working chatbot, quiz or progress modules. Those other backend modules are not assigned based on this ZIP alone.

## 2. File placement and responsibilities

Copy the folders from this package into the team's `LanguageLearningPlatform/` root, **not** into the `frontend/` folder. For example `models/User.php` goes in `LanguageLearningPlatform/models/User.php`.

| File | What it does | Ownership |
|---|---|---|
| config/database.php | Singleton PDO/MySQL connection | Shared infrastructure |
| models/User.php | Create/read/update/delete database rows, whitelist public fields | Your module; coordinate with team |
| controllers/AuthController.php | Signup, login, logout | Your module |
| controllers/ProfileController.php | View/update/delete own account | Your module; new file not in original tree |
| routes/auth.php | Maps auth and profile URLs to controllers | Your module |
| middleware/authMiddleware.php | Secure session lifecycle and login guard | Shared infrastructure |
| middleware/roleMiddleware.php | Checks server-side roles | Shared infrastructure |
| middleware/validationMiddleware.php | Validates signup, login, profile | Your rules; merge with shared middleware |
| utils/helpers.php | JSON parsing, write-header guard, duplicate error helper | Shared infrastructure |
| utils/response.php | Consistent JSON and status codes | Shared infrastructure |
| public/index.php | PHP entry point / request dispatcher | Shared infrastructure |
| database/users.sql | Standalone users table SQL | Your data design; merge into team SQL |
| public/frontend/Home.html, Login.html, Signup.html, Profile.html | Actual screens | Your module |
| public/css/style.css | Your original CSS plus small new styles | Shared path; merge if team uses it |
| public/js/main.js | Common API and UI helpers | Shared path |
| public/js/auth.js, profile.js | Connect forms to PHP using Fetch | Your module |
| .env.example | Example DB config; copy as .env | Shared configuration |
| .gitignore, .htaccess | Exclude secrets; optional Apache protection | Shared configuration |
| tests/validation_test.php, tests/api_test.py | Unit and HTTP tests | Your module |
| docs/diagrams.md | Use case, class, sequence and data design sources | Your module |

No StudentController/TutorController/AdminController is necessary for these four pages: the profile is shared. Do not create duplicate User classes or routers. Gamification, learning paths, quizzes, forum, resources, chatbot and dashboards belong to other modules unless the team says otherwise. Do not overwrite existing config, index.php, auth middleware, shared CSS, routes or .env without comparing the versions. If your teammate has already created the `users` table, agree on column names, IDs, language representation and role policy before merging. `CREATE TABLE IF NOT EXISTS` does not modify a pre-existing table.

## 3. How to run independently on Windows (XAMPP + PHP)

Requirements: PHP 8.1+ with `pdo_mysql`, a running MySQL/MariaDB server (e.g. XAMPP), browser; Python 3 only for the optional HTTP tests. Use a separate development database or isolated MySQL instance when testing; do not run deletion tests against live data.

1. Extract the ZIP. Open the `LinguaFlow_Auth_Profile` folder in VS Code. For the standalone demo you may keep this folder outside htdocs.
2. Open XAMPP Control Panel and start MySQL. If using phpMyAdmin, also start Apache. Visit `http://localhost/phpmyadmin/`, open Import, choose `database/users.sql`, and click Import/Go. Alternatively paste the SQL in the SQL tab. It creates `language_learning_platform` and `users`.
3. From the VS Code PowerShell terminal in the project root:

   ```powershell
   Copy-Item .env.example .env
   ```

   Edit `.env` to match your real MySQL host, port, database name, username and password. If testing in a separately named DB, also edit the `CREATE DATABASE` and `USE` lines in the SQL before importing. Default XAMPP local settings are examples, not guaranteed. Never commit `.env`.
4. Check the PHP driver and launch the PHP development server with only the public directory accessible:

   ```powershell
   & 'C:\xampp\php\php.exe' -m | Select-String pdo_mysql
   & 'C:\xampp\php\php.exe' -S localhost:8000 -t public
   ```

   If PHP is on PATH, use `php -S localhost:8000 -t public` instead. Leave that terminal running. If port 8000 is busy, choose another unused port and change your browser/test URL. You do not need Live Server or Node.js for this PHP implementation.
5. Open `http://localhost:8000/` or `http://localhost:8000/frontend/Home.html`. Do not open the HTML file directly (`file://`) or through the VS Code Live Server extension. The frontend and PHP API must be same-origin.
6. Click Get Started, register using a test email and password, view the profile, change the name/language/goal, click Save Changes, refresh, log out and log back in. Verify that the updates persist in MySQL.
7. In phpMyAdmin, open the `users` table. Show that the password column is a hash, not the plaintext password. Use the Delete My Account form with the test account only; it requires the password and confirmation. Check that the row disappears and you cannot log in again.

For a shared deployment, use a web server whose document root is the project's `public/` directory. The supplied root `.htaccess` is only a fallback for Apache with the necessary modules and AllowOverride settings, and must be coordinated with your team. Use HTTPS outside local development. The implementation uses same-origin requests, no permissive CORS, and a required custom request header on writes.

## 4. API contract (Postman)

Base: `http://localhost:8000/index.php?route=`. For POST/PUT/DELETE requests include `X-LinguaFlow-Request: 1`. For requests with JSON bodies include `Content-Type: application/json`. Let Postman keep the `LINGUAFLOW_SESSION` cookie; it identifies the logged-in user. No Bearer token is required.

| Method | route | Body | Expected success |
|---|---|---|---|
| POST | auth/signup | name, email, password, confirmPassword, role | 201 |
| POST | auth/login | email, password | 200 |
| GET | profile | none | 200 |
| PUT | profile | name, preferredLanguage, learningGoal | 200 |
| DELETE | profile | password | 200 |
| POST | auth/logout | none | 200 |

Example signup body:
```json
{"name":"Test Student","email":"student@example.test","password":"Example123","confirmPassword":"Example123","role":"student"}
```
Example login body:
```json
{"email":"student@example.test","password":"Example123"}
```
Example update body:
```json
{"name":"Updated Student","preferredLanguage":"French","learningGoal":"Grammar"}
```
Example delete body:
```json
{"password":"Example123"}
```
Example success response:
```json
{"success":true,"message":"Profile loaded.","data":{"user":{"id":1,"name":"Test Student","email":"student@example.test","role":"student","preferredLanguage":"English","learningGoal":"Conversation"}}}
```
Errors return a `success: false` response with a message and errors object/array. Status codes: 400 malformed JSON; 401 not logged in/invalid login; 403 forbidden role, missing write header or incorrect deletion password; 404 unknown route; 405 wrong HTTP method; 409 duplicate email or foreign-key deletion restriction; 415 wrong content type; 422 validation error; 500 server error. The ID is taken from the session, not the browser's form or URL.

## 5. Data design

| Column | Type | Rules |
|---|---|---|
| id | INT UNSIGNED | Primary key, auto-increment |
| name | VARCHAR(100) | Required |
| email | VARCHAR(254) | Required, unique |
| password_hash | VARCHAR(255) | Required, hash only |
| role | ENUM(student,tutor,admin) | Student/tutor can self-register; admin cannot |
| preferred_language | VARCHAR(50) | Default English; validated allowed values |
| learning_goal | VARCHAR(50) | Default Conversation; validated allowed values |
| created_at | TIMESTAMP | Default current time |
| updated_at | TIMESTAMP | Automatically updated on change |

Language/goal choices match the supplied HTML exactly. The original six-character minimum password is preserved; for a production deployment agree on a stronger password policy, rate limiting and account recovery. Email confirmation, password reset, tutor approval and dashboard redirection were not specified by the supplied files and are not implemented. For team integration, confirm whether preferred language should instead reference the `languages` table and whether tutors require approval. Account deletion is an explicit additional design decision to demonstrate full user CRUD: students/tutors delete only their own account, admins cannot self-delete through this endpoint. Team foreign keys may restrict or cascade related records; review deletion policy before merging and remove/disable self-delete if the team does not authorize it.

## 6. Request flow and design patterns

`HTML form → JavaScript fetch → public/index.php → routes/auth.php → Controller → Validation/Session checks → User model → PDO → MySQL → JSON → UI`

- MVC-style separation: HTML/CSS/JS = View; controllers handle application logic; User = Model. Router dispatches requests. 
- Singleton design pattern: Database::connection() creates one PDO instance and reuses it within a single PHP request. It is not one connection shared by every browser or across every request.
- Dependency injection: controllers receive a User model in their constructors. This makes responsibilities explicit.
- Security: password_hash/password_verify, prepared SQL statements, unique email constraint, server-side validation, session ID regeneration on login, HttpOnly and SameSite cookies, custom write header, server-side role and identity checks. Only safe fields are returned as JSON. Never commit secrets. Keep public files separate from backend files.

## 7. Test procedure and verified results

With PHP running, use another terminal in the project root:

```powershell
& 'C:\xampp\php\php.exe' tests/validation_test.php
python tests/api_test.py
python tests/api_test.py --integration
```

The first script performs 17 checks (validation, role and ID tampering, password hashing, public data). The second performs 12 HTTP checks without a database and, when `--integration` is provided, also exercises registration, duplicate email, session, update persistence, wrong password, account deletion, and login after deletion. It creates and deletes a randomly named disposable test account. Use only your test database. If Python is not installed, do the same actions in Postman using section 4.

Verified in the authoring environment: PHP syntax checks passed for all 12 PHP files, JavaScript syntax checks passed for all 3 files, all 17 validation checks passed, and all 12 database-independent HTTP checks passed. **Not verified:** live MySQL CRUD, browser UI rendering/interactions, full integration with the team's schema or router. The authoring PHP has no installed PDO database drivers; run `--integration` on your machine with MySQL. Do not present pending tests as passed.

Manual acceptance checklist:

| Action | Expected outcome | Actual result |
|---|---|---|
| Register student and tutor using distinct test emails | Account created and profile opens | Pending local test |
| Duplicate email | 409; no duplicate row | Pending local test |
| Login with wrong password | 401 | Pending local test |
| Open profile without session | Redirect to Login; API 401 | API verified; UI pending |
| Update profile, refresh and log in again | New values persist | Pending local test |
| Change email/role using Postman PUT | Rejected, 422 | Validator verified; DB-backed HTTP pending |
| Delete test account with wrong password | 403; account remains | Pending local test |
| Delete test account with correct password | Row removed; session destroyed | Pending local test |

## 8. Rubric mapping (module contribution, not a guaranteed project grade)

| Criterion | Marks | What this module contributes |
|---|---:|---|
| Diagrams | 15 | Editable Mermaid diagram sources in docs/diagrams.md; team must combine modules and follow required diagram types |
| Data Design | 5 | users schema, primary key, unique email, field definitions |
| UI | 5 | Four frontend screens, matching CSS, user feedback |
| Implementation | 10 | PHP controllers, model and API, connected frontend |
| Validation | 5 | Backend validation, allowed roles and fields, password confirmation |
| CRUD operations | 5 | Signup/create, profile/read, update, delete |
| Design pattern | 5 | Singleton PDO and MVC-style separation |
| Authentication | 5 | Signup/login/logout and protected profile, password hashing |
| Clean code | 5 | Separated responsibilities, meaningful names, prepared statements |
| Test | 10 | Unit/HTTP test scripts, local integration checklist |
| Plan & Task dist | 5 | Module scope and suggested tasks below; actual team allocation must be recorded |
| Github | 5 | Git-ready files and suggested commands; no remote commits made |
| Individual discussion | 20 | Understand code and demo; see questions below |

Suggested task plan: (1) finalize user schema and role policy with team; (2) integrate authentication and profile; (3) connect frontend; (4) run Postman and UI tests; (5) merge and document your contributions. Record actual dates, tasks and names in the team's plan rather than claiming invented assignments.

## 9. GitHub workflow (existing team repository)

From your team repository root after reviewing changes:

```powershell
 git status
 git switch -c feature/auth-profile
 # Copy your module, carefully merging any shared files.
 git add models/User.php controllers/AuthController.php controllers/ProfileController.php routes/auth.php
 git add public/frontend/Home.html public/frontend/Login.html public/frontend/Signup.html public/frontend/Profile.html public/js/auth.js public/js/profile.js
 # Add the other reviewed, relevant shared files, SQL, tests and docs individually.
 git status
 git diff --cached
 git commit -m "Implement authentication and profile module"
 git push -u origin feature/auth-profile
```

Then open a pull request into the branch your team uses. Do not push directly to main without team approval. Ensure `.env` is excluded and `.env.example` is safe to commit. No GitHub repo was supplied, so no changes were pushed.

## 10. Individual discussion: questions to prepare

1. What is your part? Home, Signup, Login, Profile, and the related user/authentication API.
2. Why not use localStorage for passwords? Browser storage is not trusted and may expose passwords; server stores hashes and uses a session cookie.
3. What is the difference between hashing and encryption? Password hashing is one-way; login verifies the candidate using password_verify rather than decrypting.
4. What is authentication vs authorization? Authentication identifies the user; authorization checks allowed roles and which resources they can access.
5. Why is the role not editable? To prevent privilege escalation. Registration allows only student/tutor, profile update rejects role and email changes.
6. How do you avoid SQL injection? PDO prepares SQL with placeholders; input is bound as data instead of concatenated into SQL.
7. How do you avoid duplicate emails? A lookup provides feedback; the database UNIQUE constraint protects even concurrent requests.
8. Where are CRUD operations? User::create, findById/findByEmail, updateProfile, delete.
9. Why use Singleton? Reuse one database connection during each PHP request.
10. What is MVC in this project? Model deals with DB, View presents UI, Controller manages request logic.
11. How is a profile protected? The server obtains user_id from the session; no caller-supplied ID can select another user.
12. What happens after logout? The server destroys session state, expires the cookie, and rejects subsequent protected requests.
13. What did you test? Explain actual passing validation and HTTP tests; run database integration yourself before claiming that it passed.
