<?php
require_once '../shared/classes/BaseModel.php';

class Customer extends BaseModel {
    protected $table = 'customers';
    
    public function getActiveCustomers() {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE status = 'active' ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function searchCustomers($query) {
        $stmt = $this->db->prepare("
            SELECT * FROM {$this->table} 
            WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR company LIKE ?
            ORDER BY created_at DESC
        ");
        $searchTerm = "%{$query}%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        return $stmt->fetchAll();
    }
    
    public function getCustomersByStatus($status) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE status = ? ORDER BY created_at DESC");
        $stmt->execute([$status]);
        return $stmt->fetchAll();
    }
}
?>
