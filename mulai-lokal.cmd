@echo off
setlocal
cd /d "%~dp0"
set "PHP_EXE="
for /d %%D in ("C:\laragon\bin\php\php-8.4*") do if exist "%%~fD\php.exe" set "PHP_EXE=%%~fD\php.exe"
if not defined PHP_EXE set "PHP_EXE=php"
if not exist "vendor\autoload.php" goto setup
if not exist ".env" goto setup
echo Pastikan MySQL Laragon aktif. Buka http://127.0.0.1:8000
echo Tekan Ctrl+C untuk menghentikan server ini.
pushd public
"%PHP_EXE%" -d max_execution_time=90 -d display_errors=0 -d upload_max_filesize=10M -d post_max_size=64M -d memory_limit=512M -S 127.0.0.1:8000 "..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
popd
if errorlevel 1 pause
exit /b
:setup
echo Ikuti langkah instalasi baru di README.md.
pause
exit /b 1
