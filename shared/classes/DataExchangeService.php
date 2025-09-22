<?php
/**
 * Data Exchange Service for Cross-System Communication
 */
class DataExchangeService {
    private $db;
    
    public function __construct() {
        require_once __DIR__ . '/../config/config.php';
        $this->db = DatabaseConfig::getConnection();
    }
    
    /**
     * Get customers for other systems to use
     */
    public function getCustomers($status = null) {
        $sql = "SELECT id, CONCAT(first_name, ' ', last_name) as name, email, phone, company, status FROM customers";
        if ($status) {
            $sql .= " WHERE status = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$status]);
        } else {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }
    
    /**
     * Get employees for other systems to use
     */
    public function getEmployees($department = null) {
        $sql = "SELECT id, employee_id, CONCAT(first_name, ' ', last_name) as name, email, department, position, status FROM employees WHERE status = 'active'";
        if ($department) {
            $sql .= " AND department = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$department]);
        } else {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }
    
    /**
     * Get available rooms for booking
     */
    public function getAvailableRooms() {
        $stmt = $this->db->prepare("SELECT id, room_number, room_type, price_per_night, capacity FROM rooms WHERE status = 'available'");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get products with stock information
     */
    public function getProducts($lowStockOnly = false) {
        $sql = "SELECT id, product_code, name, category, unit_price, stock_quantity, min_stock_level, status FROM products WHERE status = 'active'";
        if ($lowStockOnly) {
            $sql .= " AND stock_quantity <= min_stock_level";
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get menu items for ordering
     */
    public function getMenuItems($category = null) {
        $sql = "SELECT id, name, category, price, preparation_time FROM menu_items WHERE available = 1";
        if ($category) {
            $sql .= " AND category = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$category]);
        } else {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }
    
    /**
     * Get events for employee scheduling
     */
    public function getUpcomingEvents() {
        $stmt = $this->db->prepare("SELECT id, title, event_date, start_time, end_time, venue, status FROM events WHERE event_date >= CURDATE() AND status IN ('planned', 'active')");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Create financial transaction from other systems
     */
    public function createTransaction($type, $amount, $description, $category, $referenceNumber = null) {
        $stmt = $this->db->prepare("
            INSERT INTO transactions (transaction_type, amount, description, category, transaction_date, reference_number, status) 
            VALUES (?, ?, ?, ?, CURDATE(), ?, 'completed')
        ");
        return $stmt->execute([$type, $amount, $description, $category, $referenceNumber]);
    }
    
    /**
     * Create maintenance request from other systems
     */
    public function createMaintenanceRequest($title, $description, $location, $priority = 'medium') {
        $stmt = $this->db->prepare("
            INSERT INTO maintenance_requests (title, description, location, priority, status, requested_date) 
            VALUES (?, ?, ?, ?, 'open', CURDATE())
        ");
        return $stmt->execute([$title, $description, $location, $priority]);
    }
    
    /**
     * Update product stock (for inventory system integration)
     */
    public function updateProductStock($productId, $quantity, $operation = 'subtract') {
        $operator = $operation === 'add' ? '+' : '-';
        $stmt = $this->db->prepare("UPDATE products SET stock_quantity = stock_quantity {$operator} ? WHERE id = ?");
        return $stmt->execute([$quantity, $productId]);
    }
    
    /**
     * Check room availability for booking
     */
    public function checkRoomAvailability($roomId, $checkIn, $checkOut) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as conflicting_reservations 
            FROM reservations 
            WHERE room_id = ? 
            AND status NOT IN ('cancelled', 'checked_out')
            AND (
                (check_in_date <= ? AND check_out_date > ?) OR
                (check_in_date < ? AND check_out_date >= ?) OR
                (check_in_date >= ? AND check_out_date <= ?)
            )
        ");
        $stmt->execute([$roomId, $checkIn, $checkIn, $checkOut, $checkOut, $checkIn, $checkOut]);
        $result = $stmt->fetch();
        return $result['conflicting_reservations'] == 0;
    }
    
    /**
     * Get system statistics for dashboard
     */
    public function getSystemStatistics() {
        $stats = [];
        
        // Customer stats
        $stmt = $this->db->prepare("SELECT status, COUNT(*) as count FROM customers GROUP BY status");
        $stmt->execute();
        $stats['customers'] = $stmt->fetchAll();
        
        // Employee stats
        $stmt = $this->db->prepare("SELECT department, COUNT(*) as count FROM employees WHERE status = 'active' GROUP BY department");
        $stmt->execute();
        $stats['employees'] = $stmt->fetchAll();
        
        // Financial stats
        $stmt = $this->db->prepare("
            SELECT 
                transaction_type,
                SUM(amount) as total,
                COUNT(*) as count 
            FROM transactions 
            WHERE status = 'completed' 
            GROUP BY transaction_type
        ");
        $stmt->execute();
        $stats['financial'] = $stmt->fetchAll();
        
        // Hotel stats
        $stmt = $this->db->prepare("SELECT status, COUNT(*) as count FROM rooms GROUP BY status");
        $stmt->execute();
        $stats['hotel'] = $stmt->fetchAll();
        
        return $stats;
    }
    
    /**
     * Get financial transactions
     */
    public function getTransactions($type = null, $limit = null) {
        $sql = "SELECT * FROM transactions WHERE 1=1";
        $params = [];
        
        if ($type) {
            $sql .= " AND transaction_type = ?";
            $params[] = $type;
        }
        
        $sql .= " ORDER BY transaction_date DESC";
        
        if ($limit) {
            $sql .= " LIMIT ?";
            $params[] = $limit;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get hotel reservations
     */
    public function getReservations($status = null) {
        $sql = "SELECT r.*, ro.room_number, ro.room_type, ro.price_per_night 
                FROM reservations r 
                JOIN rooms ro ON r.room_id = ro.id WHERE 1=1";
        $params = [];
        
        if ($status) {
            $sql .= " AND r.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY r.check_in_date DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get restaurant orders
     */
    public function getOrders($status = null) {
        $sql = "SELECT * FROM orders WHERE 1=1";
        $params = [];
        
        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY order_date DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get maintenance requests
     */
    public function getMaintenanceRequests($status = null) {
        $sql = "SELECT * FROM maintenance_requests WHERE 1=1";
        $params = [];
        
        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY requested_date DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get events
     */
    public function getEvents($status = null) {
        $sql = "SELECT * FROM events WHERE 1=1";
        $params = [];
        
        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY event_date DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get customer by email (for auto-population)
     */
    public function getCustomerByEmail($email) {
        $sql = "SELECT * FROM customers WHERE email = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get employee by email
     */
    public function getEmployeeByEmail($email) {
        $sql = "SELECT * FROM employees WHERE email = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Auto-create financial transaction from system operation
     */
    public function autoCreateTransaction($type, $amount, $description, $category, $referenceNumber, $sourceSystem) {
        $data = [
            'transaction_type' => $type,
            'amount' => $amount,
            'description' => $description . ' (Auto-generated from ' . $sourceSystem . ')',
            'category' => $category,
            'transaction_date' => date('Y-m-d'),
            'reference_number' => $referenceNumber,
            'status' => 'completed'
        ];
        return $this->createTransaction($type, $amount, $data['description'], $category, $referenceNumber);
    }
    
    /**
     * Get suppliers (customers with company)
     */
    public function getSuppliers() {
        $sql = "SELECT * FROM customers WHERE company IS NOT NULL AND company != '' ORDER BY company";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get customer history (reservations, orders, events)
     */
    public function getCustomerHistory($customerId) {
        $history = [];
        
        // Hotel reservations
        $sql = "SELECT 'hotel' as type, r.*, ro.room_number 
                FROM reservations r 
                JOIN rooms ro ON r.room_id = ro.id 
                WHERE r.guest_email = (SELECT email FROM customers WHERE id = ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$customerId]);
        $history['reservations'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Restaurant orders
        $sql = "SELECT 'restaurant' as type, * FROM orders 
                WHERE customer_name = (SELECT CONCAT(first_name, ' ', last_name) FROM customers WHERE id = ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$customerId]);
        $history['orders'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $history;
    }
    
    /**
     * Assign customer to employee
     */
    public function assignCustomerToEmployee($data) {
        $sql = "INSERT INTO employee_customer_assignments (employee_id, customer_id, assignment_type, notes, assigned_date) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['employee_id'],
            $data['customer_id'],
            $data['assignment_type'],
            $data['notes'],
            $data['assigned_date']
        ]);
    }
    
    /**
     * Assign maintenance request to employee
     */
    public function assignMaintenanceToEmployee($data) {
        $sql = "INSERT INTO employee_maintenance_assignments (employee_id, maintenance_id, role, assigned_date) 
                VALUES (?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['employee_id'],
            $data['maintenance_id'],
            $data['role'],
            $data['assigned_date']
        ]);
    }
    
    /**
     * Get employee assignments (customers and maintenance)
     */
    public function getEmployeeAssignments($employeeId) {
        $assignments = [];
        
        // Customer assignments
        $sql = "SELECT eca.*, c.first_name, c.last_name, c.email, c.company 
                FROM employee_customer_assignments eca 
                JOIN customers c ON eca.customer_id = c.id 
                WHERE eca.employee_id = ? 
                ORDER BY eca.assigned_date DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$employeeId]);
        $assignments['customers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Maintenance assignments
        $sql = "SELECT ema.*, m.title, m.description, m.priority, m.status 
                FROM employee_maintenance_assignments ema 
                JOIN maintenance_requests m ON ema.maintenance_id = m.id 
                WHERE ema.employee_id = ? 
                ORDER BY ema.assigned_date DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$employeeId]);
        $assignments['maintenance'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $assignments;
    }
    
    /**
     * Add attendee to event
     */
    public function addEventAttendee($eventId, $customerId) {
        $sql = "INSERT IGNORE INTO event_attendees (event_id, customer_id, registered_at) VALUES (?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$eventId, $customerId, date('Y-m-d H:i:s')]);
    }
    
    /**
     * Get event attendees
     */
    public function getEventAttendees($eventId) {
        $sql = "SELECT ea.*, c.first_name, c.last_name, c.email, c.company 
                FROM event_attendees ea 
                JOIN customers c ON ea.customer_id = c.id 
                WHERE ea.event_id = ? 
                ORDER BY c.first_name, c.last_name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$eventId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get event attendee IDs only
     */
    public function getEventAttendeeIds($eventId) {
        $sql = "SELECT customer_id FROM event_attendees WHERE event_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$eventId]);
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'customer_id');
    }
}
?>
