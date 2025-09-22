<?php
/**
 * Database Configuration for Integrated Systems
 */
class DatabaseConfig {
    public const HOST = 'localhost';
    public const USERNAME = 'root';
    public const PASSWORD = '';
    public const DATABASE = 'integrated_systems_db';
    
    public static function getConnection() {
        try {
            $pdo = new PDO(
                "mysql:host=" . self::HOST . ";dbname=" . self::DATABASE . ";charset=utf8mb4",
                self::USERNAME,
                self::PASSWORD,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
            return $pdo;
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
}

/**
 * System Configuration
 */
class SystemConfig {
    public const SYSTEMS = [
        'admin-dashboard' => ['name' => 'System Admin Dashboard', 'port' => 8000, 'status' => 'active'],
        'crm-system' => ['name' => 'Customer Relationship Management', 'port' => 8001, 'status' => 'active'],
        'employee-system' => ['name' => 'Employee Management System', 'port' => 8002, 'status' => 'active'],
        'event-system' => ['name' => 'Event Management System', 'port' => 8003, 'status' => 'active'],
        'financial-system' => ['name' => 'Financial Management System', 'port' => 8004, 'status' => 'active'],
        'hotel-system' => ['name' => 'Hotel Reservation System', 'port' => 8005, 'status' => 'active'],
        'inventory-system' => ['name' => 'Inventory Management System', 'port' => 8006, 'status' => 'active'],
        'maintenance-system' => ['name' => 'Maintenance Management System', 'port' => 8007, 'status' => 'active'],
        'restaurant-system' => ['name' => 'Restaurant Management System', 'port' => 8008, 'status' => 'active']
    ];
    
    public static function getSystemUrl($systemKey) {
        if (isset(self::SYSTEMS[$systemKey])) {
            return "http://localhost:" . self::SYSTEMS[$systemKey]['port'];
        }
        return null;
    }
}
?>
