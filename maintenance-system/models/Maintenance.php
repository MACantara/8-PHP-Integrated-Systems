<?php
require_once '../shared/classes/BaseModel.php';

class Maintenance extends BaseModel {
    protected $table = 'maintenance_requests';
    
    public function __construct() {
        parent::__construct();
    }
    
    public function findByStatus($status) {
        $sql = "SELECT * FROM {$this->table} WHERE status = ? ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function findByPriority($priority) {
        $sql = "SELECT * FROM {$this->table} WHERE priority = ? ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$priority]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function findByAssignee($assignedTo) {
        $sql = "SELECT * FROM {$this->table} WHERE assigned_to = ? ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$assignedTo]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getOverdueRequests() {
        $sql = "SELECT * FROM {$this->table} WHERE due_date IS NOT NULL AND due_date < NOW() AND status != 'completed' ORDER BY due_date ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getRequestsByCategory() {
        $sql = "SELECT category, COUNT(*) as count FROM {$this->table} GROUP BY category ORDER BY count DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function updateStatus($requestId, $status, $assignedTo = null) {
        $updateFields = ['status = ?'];
        $params = [$status];
        
        if ($assignedTo) {
            $updateFields[] = 'assigned_to = ?';
            $params[] = $assignedTo;
        }
        
        if ($status === 'completed') {
            $updateFields[] = 'completed_at = NOW()';
        }
        
        $updateFields[] = 'updated_at = NOW()';
        $params[] = $requestId;
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $updateFields) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
}
