# 8 PHP Integrated Systems

A comprehensive business management platform with 8 integrated MVP systems utilizing a centralized MySQL database.

## Systems Overview

1. **Customer Relationship Management (CRM)** - Port 8001
2. **Employee Management System** - Port 8002
3. **Event Management System** - Port 8003
4. **Financial Management System** - Port 8004
5. **Hotel Reservation System** - Port 8005
6. **Inventory Management System** - Port 8006
7. **Maintenance Management System** - Port 8007
8. **Restaurant Management System** - Port 8008
9. **System Admin Dashboard** - Port 8000

## Technologies Used

- **Backend**: Modular PHP with OOP concepts
- **Frontend**: Tailwind CSS (via CDN), Bootstrap Icons
- **Database**: MySQL (Centralized)
- **Architecture**: Microservices with shared database

## Getting Started

1. Ensure MySQL is running
2. Import the database schema from `database/schema.sql`
3. Run `start-servers.bat` to start all PHP development servers
4. Access the admin dashboard at `http://localhost:8000`

## Project Structure

```
8-PHP-Integrated-Systems/
├── admin-dashboard/           # System Admin Dashboard (Port 8000)
├── crm-system/               # Customer Relationship Management (Port 8001)
├── employee-system/          # Employee Management (Port 8002)
├── event-system/             # Event Management (Port 8003)
├── financial-system/         # Financial Management (Port 8004)
├── hotel-system/             # Hotel Reservation (Port 8005)
├── inventory-system/         # Inventory Management (Port 8006)
├── maintenance-system/       # Maintenance Management (Port 8007)
├── restaurant-system/        # Restaurant Management (Port 8008)
├── shared/                   # Shared components and utilities
│   ├── config/              # Database and system configuration
│   ├── classes/             # Shared PHP classes
│   └── components/          # Reusable UI components
├── database/                # Database schema and migrations
└── start-servers.bat        # Script to start all systems
```

## Features

Each system includes:
- CRUD operations for core entities
- System health monitoring
- Real-time status updates
- Responsive design with Tailwind CSS
- Bootstrap Icons integration
- PHP OOP architecture

## System Health Monitoring

The admin dashboard provides:
- Real-time system status
- Performance metrics
- Error tracking
- Database connection monitoring
- Quick navigation to all systems
