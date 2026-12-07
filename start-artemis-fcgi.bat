@echo off
setlocal
REM ---------------------------------------------------------------------------
REM ARTEMIS FastCGI listener (PHP 8.3)
REM
REM XAMPP's Apache runs mod_php 8.0 for every other site in htdocs, but this
REM project is Laravel 13 and needs PHP >= 8.3. conf/extra/httpd-artemis.conf
REM forwards .php in artemis-laravel/public to this listener.
REM
REM Leave this window open while you use the app at:
REM     http://localhost/artemis-laravel/public/
REM
REM (For plain local dev you can skip all of this and just run serve.bat,
REM  which uses php83's built-in server and needs no Apache at all.)
REM ---------------------------------------------------------------------------

set PHP_FCGI_MAX_REQUESTS=0
if defined PHP_INI_SCAN_DIR (
    set "PHP_INI_SCAN_DIR=%PHP_INI_SCAN_DIR%;%~dp0config\php"
) else (
    set "PHP_INI_SCAN_DIR=%~dp0config\php"
)

echo Starting PHP 8.3 FastCGI listener on 127.0.0.1:9083 ...
echo Press Ctrl+C to stop.
echo.

"C:\xampp\php83\php-cgi.exe" -b 127.0.0.1:9083
