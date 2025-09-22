<?php
require_once '../shared/classes/BaseModel.php';

class MenuItem extends BaseModel {
    protected $table = 'menu_items';
    
    public function getAvailableItems() {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE available = 1 ORDER BY category, name");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function getItemsByCategory($category) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE category = ? AND available = 1 ORDER BY name");
        $stmt->execute([$category]);
        return $stmt->fetchAll();
    }
}

class Order extends BaseModel {
    protected $table = 'orders';
    
    public function getActiveOrders() {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE status IN ('pending', 'preparing', 'ready') ORDER BY order_date ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function getTodaysRevenue() {
        $stmt = $this->db->prepare("SELECT SUM(total_amount) as revenue FROM {$this->table} WHERE DATE(order_date) = CURDATE() AND status = 'served'");
        $stmt->execute();
        return $stmt->fetch()['revenue'] ?? 0;
    }
}
?>
