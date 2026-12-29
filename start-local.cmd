@echo off
setlocal
cd /d "%~dp0"
echo Starting SmartCommerce from: %CD%
echo Website: http://127.0.0.1:8026
php artisan serve --host=127.0.0.1 --port=8026 --no-reload
if errorlevel 1 pause
