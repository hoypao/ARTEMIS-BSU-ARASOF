@echo off
setlocal
title ARTEMIS Local Server
set "ARTEMIS_CHECK="
set "ARTEMIS_NO_BROWSER="
if /I "%~1"=="--check" set "ARTEMIS_CHECK=-Check"
if /I "%~1"=="--no-browser" set "ARTEMIS_NO_BROWSER=-NoBrowser"
if /I "%~2"=="--no-browser" set "ARTEMIS_NO_BROWSER=-NoBrowser"

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\serve-artemis.ps1" %ARTEMIS_CHECK% %ARTEMIS_NO_BROWSER%
set "ARTEMIS_EXIT_CODE=%ERRORLEVEL%"
if not "%ARTEMIS_EXIT_CODE%"=="0" if "%~1"=="" pause
exit /b %ARTEMIS_EXIT_CODE%
