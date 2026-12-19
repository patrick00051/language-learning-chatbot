@echo off
setlocal
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" set "PHP=php"
set "TUTOR_PREVIEW=1"
set "DB_NAME=linguaflow_tutor_preview"
set "DB_HOST=127.0.0.1"
"%PHP%" tools\demo.php || goto fail
if not exist "%LOCALAPPDATA%\LinguaFlowTutorPreview\sessions" mkdir "%LOCALAPPDATA%\LinguaFlowTutorPreview\sessions"
start "" http://127.0.0.1:8076/frontend/Login.html
"%PHP%" -d session.save_path="%LOCALAPPDATA%\LinguaFlowTutorPreview\sessions" -S 127.0.0.1:8076 -t "language chatbot\public" tools\router.php
exit /b
:fail
echo Check PHP, pdo_mysql and XAMPP MySQL. Use DB_USER, DB_PASSWORD and DB_PORT if needed.
pause
