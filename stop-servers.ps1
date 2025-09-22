# PowerShell script to stop all PHP servers
Write-Host "Stopping all PHP development servers..." -ForegroundColor Red
Write-Host ""

# Stop all PHP processes
Get-Process php -ErrorAction SilentlyContinue | Stop-Process -Force

Write-Host "All PHP servers stopped." -ForegroundColor Green
Write-Host ""
Read-Host "Press any key to continue"
