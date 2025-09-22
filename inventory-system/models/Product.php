<?php
require_once '../shared/classes/BaseModel.php';

class Product extends BaseModel {
    protected $table = 'products';
    
    public function getLowStockProducts() {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE stock_quantity <= min_stock_level ORDER BY stock_quantity ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function getProductsByCategory($category) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE category = ? ORDER BY name");
        $stmt->execute([$category]);
        return $stmt->fetchAll();
    }
    
    public function getTotalInventoryValue() {
        $stmt = $this->db->prepare("SELECT SUM(unit_price * stock_quantity) as total FROM {$this->table}");
        $stmt->execute();
        return $stmt->fetch()['total'] ?? 0;
    }
}
?>
