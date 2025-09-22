<?php
require_once '../shared/classes/BaseModel.php';

class Inventory extends BaseModel {
    protected $table = 'products';
    
    public function __construct() {
        parent::__construct();
    }
    
    public function getLowStockProducts() {
        $sql = "SELECT * FROM {$this->table} WHERE stock_quantity <= min_stock_level AND stock_quantity > 0 ORDER BY stock_quantity ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getCategories() {
        $sql = "SELECT DISTINCT category FROM {$this->table} WHERE category IS NOT NULL AND category != '' ORDER BY category";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    public function getTotalInventoryValue() {
        $sql = "SELECT SUM(stock_quantity * unit_price) as total_value FROM {$this->table}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total_value'] ?? 0;
    }
    
    public function findByCategory($category) {
        $sql = "SELECT * FROM {$this->table} WHERE category = ? ORDER BY name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$category]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function updateStock($productId, $newQuantity) {
        $sql = "UPDATE {$this->table} SET stock_quantity = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$newQuantity, $productId]);
    }
    
    public function findBySku($sku) {
        $sql = "SELECT * FROM {$this->table} WHERE product_code = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$sku]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
