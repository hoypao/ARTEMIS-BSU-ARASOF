@echo off
setlocal
cd /d "%~dp0"
title ARTEMIS - Hostinger AI worker
set "ARTEMIS_PHP=C:\xampp\php83\php.exe"
if not exist "%ARTEMIS_PHP%" (
    echo The ARTEMIS PHP 8.3 installation is missing.
    pause
    exit /b 1
)
"%ARTEMIS_PHP%" artisan artemis:hostinger-worker %*
if errorlevel 1 (
    pause
    exit /b 1
)
