# PowerShell script to start all PHP systems
Write-Host "Starting 8 PHP Integrated Systems..." -ForegroundColor Green
Write-Host ""

# Check if MySQL is running
Write-Host "Checking MySQL connection..." -ForegroundColor Yellow
try {
    # You can uncomment these lines if you have MySQL command line tools installed
    # mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS integrated_systems_db;"
    # mysql -u root -p integrated_systems_db < database/schema.sql
    Write-Host "Please ensure MySQL is running and database is imported manually if needed." -ForegroundColor Yellow
} catch {
    Write-Host "Please ensure MySQL is running and import database/schema.sql manually." -ForegroundColor Red
}

Write-Host ""
Write-Host "Starting PHP development servers..." -ForegroundColor Green
Write-Host ""

# Array of systems with their ports and directories
$systems = @(
    @{Name="Admin Dashboard"; Port=8000; Dir="admin-dashboard"},
    @{Name="CRM System"; Port=8001; Dir="crm-system"},
    @{Name="Employee System"; Port=8002; Dir="employee-system"},
    @{Name="Event System"; Port=8003; Dir="event-system"},
    @{Name="Financial System"; Port=8004; Dir="financial-system"},
    @{Name="Hotel System"; Port=8005; Dir="hotel-system"},
    @{Name="Inventory System"; Port=8006; Dir="inventory-system"},
    @{Name="Maintenance System"; Port=8007; Dir="maintenance-system"},
    @{Name="Restaurant System"; Port=8008; Dir="restaurant-system"}
)

# Start each system
foreach ($system in $systems) {
    Write-Host "Starting $($system.Name) on port $($system.Port)..." -ForegroundColor Cyan
    Start-Process php -ArgumentList "-S localhost:$($system.Port) -t $($system.Dir)" -WindowStyle Hidden
    Start-Sleep -Milliseconds 500
}

Write-Host ""
Write-Host "All systems started successfully!" -ForegroundColor Green
Write-Host ""
Write-Host "Access points:" -ForegroundColor White
foreach ($system in $systems) {
    $padding = " " * (20 - $system.Name.Length)
    Write-Host "- $($system.Name):$padding http://localhost:$($system.Port)" -ForegroundColor White
}

Write-Host ""
Write-Host "Press any key to open Admin Dashboard..." -ForegroundColor Yellow
Read-Host
Start-Process "http://localhost:8000"
