@echo off
echo Stopping all PHP development servers...
echo.

echo Killing all PHP processes...
taskkill /f /im php.exe 2>nul

echo.
echo All PHP servers stopped.
echo.
pause
