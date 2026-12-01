@echo off
setlocal
title PharmaDali BI - Dev Server
cd /d "%~dp0"

echo ==========================================
echo   Starting PharmaDali BI
echo ==========================================
echo.

where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP was not found in PATH. Make sure Herd or PHP is installed.
    pause
    exit /b 1
)

where npm >nul 2>&1
if errorlevel 1 (
    echo [ERROR] npm was not found in PATH. Make sure Node.js is installed.
    pause
    exit /b 1
)

if not exist ".env" (
    if exist ".env.example" (
        echo Creating .env from .env.example...
        copy ".env.example" ".env" >nul
        call php artisan key:generate
    )
)

if not exist "vendor" (
    echo Installing PHP dependencies...
    call composer install
    if errorlevel 1 (
        echo [ERROR] composer install failed.
        pause
        exit /b 1
    )
)

if not exist "node_modules" (
    echo Installing npm dependencies...
    call npm install
    if errorlevel 1 (
        echo [ERROR] npm install failed.
        pause
        exit /b 1
    )
)

echo App URL:  http://127.0.0.1:8000
echo Press Ctrl+C to stop both servers.
echo.

set PHP_CLI_SERVER_WORKERS=1
call npx concurrently --kill-others-on-fail -c "#93c5fd,#fdba74" --names "laravel,vite" "php artisan serve --no-reload --host=127.0.0.1 --port=8000" "npm run dev"

if errorlevel 1 (
    echo.
    echo [ERROR] Dev server exited with an error.
    pause
    exit /b 1
)

endlocal
