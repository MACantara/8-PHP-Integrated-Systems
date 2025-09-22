<?php
require_once '../shared/classes/BaseModel.php';

class Employee extends BaseModel {
    protected $table = 'employees';
    
    public function getActiveEmployees() {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE status = 'active' ORDER BY first_name, last_name");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function getEmployeesByDepartment($department) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE department = ? ORDER BY first_name, last_name");
        $stmt->execute([$department]);
        return $stmt->fetchAll();
    }
    
    public function getDepartments() {
        $stmt = $this->db->prepare("SELECT DISTINCT department FROM {$this->table} ORDER BY department");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    public function searchEmployees($query) {
        $stmt = $this->db->prepare("
            SELECT * FROM {$this->table} 
            WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR employee_id LIKE ?
            ORDER BY first_name, last_name
        ");
        $searchTerm = "%{$query}%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        return $stmt->fetchAll();
    }
}
?>
