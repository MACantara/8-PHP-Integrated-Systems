<?php
require_once '../shared/classes/BaseModel.php';

class Event extends BaseModel {
    protected $table = 'events';
    
    public function getUpcomingEvents() {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE event_date >= CURDATE() ORDER BY event_date ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function getEventsByStatus($status) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE status = ? ORDER BY event_date DESC");
        $stmt->execute([$status]);
        return $stmt->fetchAll();
    }
    
    public function getLastInsertId() {
        return $this->db->lastInsertId();
    }
}
?>
