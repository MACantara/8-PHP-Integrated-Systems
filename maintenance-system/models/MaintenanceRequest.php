<?php
require_once '../shared/classes/BaseModel.php';

class MaintenanceRequest extends BaseModel {
    protected $table = 'maintenance_requests';
    
    public function getOpenRequests() {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE status = 'open' ORDER BY priority DESC, requested_date ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function getRequestsByPriority($priority) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE priority = ? ORDER BY requested_date ASC");
        $stmt->execute([$priority]);
        return $stmt->fetchAll();
    }
}
?>
