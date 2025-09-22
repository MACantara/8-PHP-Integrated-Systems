<?php
require_once '../shared/classes/BaseModel.php';

class Room extends BaseModel {
    protected $table = 'rooms';
    
    public function getAvailableRooms() {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE status = 'available' ORDER BY room_number");
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

class Reservation extends BaseModel {
    protected $table = 'reservations';
    
    public function getReservationsWithRooms() {
        $stmt = $this->db->prepare("
            SELECT r.*, ro.room_number, ro.room_type, ro.price_per_night 
            FROM {$this->table} r 
            JOIN rooms ro ON r.room_id = ro.id 
            ORDER BY r.check_in_date DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function getLastInsertId() {
        return $this->db->lastInsertId();
    }
}
?>
