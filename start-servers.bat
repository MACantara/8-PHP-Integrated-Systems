@echo off
echo Starting 8 PHP Integrated Systems...
echo.

echo Creating database if not exists...
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS integrated_systems_db;"
mysql -u root -p integrated_systems_db < database/schema.sql

echo.
echo Starting PHP development servers...
echo.

echo Starting Admin Dashboard on port 8000...
start /B php -S localhost:8000 -t admin-dashboard

echo Starting CRM System on port 8001...
start /B php -S localhost:8001 -t crm-system

echo Starting Employee System on port 8002...
start /B php -S localhost:8002 -t employee-system

echo Starting Event System on port 8003...
start /B php -S localhost:8003 -t event-system

echo Starting Financial System on port 8004...
start /B php -S localhost:8004 -t financial-system

echo Starting Hotel System on port 8005...
start /B php -S localhost:8005 -t hotel-system

echo Starting Inventory System on port 8006...
start /B php -S localhost:8006 -t inventory-system

echo Starting Maintenance System on port 8007...
start /B php -S localhost:8007 -t maintenance-system

echo Starting Restaurant System on port 8008...
start /B php -S localhost:8008 -t restaurant-system

echo.
echo All systems started successfully!
echo.
echo Access points:
echo - Admin Dashboard:     http://localhost:8000
echo - CRM System:          http://localhost:8001
echo - Employee System:     http://localhost:8002
echo - Event System:        http://localhost:8003
echo - Financial System:    http://localhost:8004
echo - Hotel System:        http://localhost:8005
echo - Inventory System:    http://localhost:8006
echo - Maintenance System:  http://localhost:8007
echo - Restaurant System:   http://localhost:8008
echo.
echo Press any key to open Admin Dashboard...
pause > nul
start http://localhost:8000
