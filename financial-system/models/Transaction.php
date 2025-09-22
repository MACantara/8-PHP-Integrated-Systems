<?php
require_once '../shared/classes/BaseModel.php';

class Transaction extends BaseModel {
    protected $table = 'transactions';
    
    public function getTotalIncome() {
        $stmt = $this->db->prepare("SELECT SUM(amount) as total FROM {$this->table} WHERE transaction_type = 'income' AND status = 'completed'");
        $stmt->execute();
        return $stmt->fetch()['total'] ?? 0;
    }
    
    public function getTotalExpenses() {
        $stmt = $this->db->prepare("SELECT SUM(amount) as total FROM {$this->table} WHERE transaction_type = 'expense' AND status = 'completed'");
        $stmt->execute();
        return $stmt->fetch()['total'] ?? 0;
    }
    
    public function getTransactionsByType($type) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE transaction_type = ? ORDER BY transaction_date DESC");
        $stmt->execute([$type]);
        return $stmt->fetchAll();
    }
}
?>
