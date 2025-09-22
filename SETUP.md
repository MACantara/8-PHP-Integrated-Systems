# Setup and Installation Guide

## Prerequisites

Before running the 8 PHP Integrated Systems, ensure you have the following installed:

1. **PHP 7.4 or higher**
   - Download from: https://www.php.net/downloads
   - Make sure PHP is added to your system PATH

2. **MySQL Server**
   - Download from: https://dev.mysql.com/downloads/mysql/
   - Or use XAMPP/WAMP for easier setup

3. **Web Browser**
   - Any modern browser (Chrome, Firefox, Edge, Safari)

## Installation Steps

### 1. Clone or Download the Project
```bash
git clone <repository-url>
cd 8-PHP-Integrated-Systems
```

### 2. Database Setup

#### Option A: Using MySQL Command Line
```sql
mysql -u root -p
CREATE DATABASE integrated_systems_db;
USE integrated_systems_db;
SOURCE database/schema.sql;
```

#### Option B: Using phpMyAdmin
1. Open phpMyAdmin in your browser
2. Create a new database named `integrated_systems_db`
3. Import the `database/schema.sql` file

#### Option C: Using MySQL Workbench
1. Open MySQL Workbench
2. Connect to your local MySQL server
3. Create a new schema named `integrated_systems_db`
4. Run the SQL script from `database/schema.sql`

### 3. Configuration

Edit the database configuration in `shared/config/config.php` if needed:

```php
public const HOST = 'localhost';        // MySQL host
public const USERNAME = 'root';         // MySQL username
public const PASSWORD = '';             // MySQL password (change if needed)
public const DATABASE = 'integrated_systems_db';
```

### 4. Start the Systems

#### Windows Batch File (Recommended)
```cmd
start-servers.bat
```

#### Windows PowerShell
```powershell
.\start-servers.ps1
```

#### Manual Start (Alternative)
Open separate command prompt windows for each system:

```cmd
php -S localhost:8000 -t admin-dashboard
php -S localhost:8001 -t crm-system
php -S localhost:8002 -t employee-system
php -S localhost:8003 -t event-system
php -S localhost:8004 -t financial-system
php -S localhost:8005 -t hotel-system
php -S localhost:8006 -t inventory-system
php -S localhost:8007 -t maintenance-system
php -S localhost:8008 -t restaurant-system
```

### 5. Access the Systems

Once started, you can access:

- **Admin Dashboard**: http://localhost:8000
- **CRM System**: http://localhost:8001
- **Employee System**: http://localhost:8002
- **Event System**: http://localhost:8003
- **Financial System**: http://localhost:8004
- **Hotel System**: http://localhost:8005
- **Inventory System**: http://localhost:8006
- **Maintenance System**: http://localhost:8007
- **Restaurant System**: http://localhost:8008

## Troubleshooting

### Common Issues

#### 1. "Port already in use" Error
- Close any existing PHP servers or change ports in the startup scripts
- Use `netstat -an | findstr :8000` to check if port is in use

#### 2. Database Connection Error
- Verify MySQL is running
- Check database credentials in `shared/config/config.php`
- Ensure the database `integrated_systems_db` exists

#### 3. PHP Not Found Error
- Make sure PHP is installed and added to system PATH
- Test by running `php -v` in command prompt

#### 4. Permission Errors
- Run command prompt as Administrator
- Check file permissions in the project directory

### PHP Extensions Required
Make sure the following PHP extensions are enabled:
- PDO
- PDO_MySQL
- JSON (usually enabled by default)

### Stopping the Servers

To stop all running PHP servers:

#### Using Batch File
```cmd
stop-servers.bat
```

#### Using PowerShell
```powershell
.\stop-servers.ps1
```

#### Manual Stop
Press `Ctrl+C` in each command prompt window running the PHP servers.

## Development Notes

### Adding New Features

Each system follows the same structure:
```
system-name/
├── index.php          # Main dashboard
├── models/            # Database models
│   └── ModelName.php
├── views/             # Additional pages (optional)
└── assets/            # System-specific assets (optional)
```

### Database Schema Changes

When modifying the database schema:
1. Update `database/schema.sql`
2. Run the new SQL statements on your local database
3. Test all affected systems

### Shared Components

- **Config**: `shared/config/config.php`
- **Base Classes**: `shared/classes/BaseModel.php`
- **UI Components**: `shared/components/UIComponents.php`

## Security Considerations

**Important**: This is a development/MVP system. For production use:

1. Add proper authentication and authorization
2. Implement input validation and sanitization
3. Use prepared statements (already implemented in BaseModel)
4. Add CSRF protection
5. Implement proper error handling
6. Use HTTPS
7. Add rate limiting
8. Implement proper logging

## System Architecture

The system uses a microservices-like architecture where:
- Each system runs on its own port
- All systems share a centralized MySQL database
- Shared components provide common functionality
- The Admin Dashboard monitors all systems

## Performance Optimization

For better performance in production:
1. Use a proper web server (Apache/Nginx) instead of PHP's built-in server
2. Enable PHP OPcache
3. Implement database indexing
4. Add caching layer (Redis/Memcached)
5. Optimize database queries
6. Implement CDN for static assets

## Support

For issues or questions:
1. Check this documentation
2. Review the troubleshooting section
3. Check system logs
4. Verify database connectivity
5. Ensure all prerequisites are met
