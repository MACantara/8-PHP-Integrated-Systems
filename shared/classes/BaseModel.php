<?php
/**
 * Base Model Class for all systems
 */
abstract class BaseModel {
    protected $db;
    protected $table;
    
    public function __construct() {
        require_once __DIR__ . '/../config/config.php';
        $this->db = DatabaseConfig::getConnection();
    }
    
    public function findAll() {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} ORDER BY id DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    public function create($data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($data);
    }
    
    public function update($id, $data) {
        $setParts = [];
        foreach (array_keys($data) as $key) {
            $setParts[] = "{$key} = :{$key}";
        }
        $setClause = implode(', ', $setParts);
        
        $sql = "UPDATE {$this->table} SET {$setClause} WHERE id = :id";
        $data['id'] = $id;
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($data);
    }
    
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    public function count() {
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM {$this->table}");
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['count'];
    }
}

/**
 * System Health Monitor
 */
class SystemHealthMonitor {
    private $db;
    
    public function __construct() {
        require_once __DIR__ . '/../config/config.php';
        $this->db = DatabaseConfig::getConnection();
    }
    
    public function checkSystemHealth($systemKey) {
        $system = SystemConfig::SYSTEMS[$systemKey] ?? null;
        if (!$system) {
            return ['status' => 'unknown', 'message' => 'System not found'];
        }
        
        $url = SystemConfig::getSystemUrl($systemKey);
        $health = [
            'system' => $systemKey,
            'name' => $system['name'],
            'port' => $system['port'],
            'url' => $url,
            'status' => 'down',
            'response_time' => 0,
            'last_checked' => date('Y-m-d H:i:s')
        ];
        
        $start = microtime(true);
        $headers = @get_headers($url, 1);
        $end = microtime(true);
        
        if ($headers && strpos($headers[0], '200') !== false) {
            $health['status'] = 'up';
            $health['response_time'] = round(($end - $start) * 1000, 2);
        }
        
        return $health;
    }
    
    public function checkDatabaseHealth() {
        try {
            $stmt = $this->db->prepare("SELECT 1");
            $stmt->execute();
            return [
                'status' => 'up',
                'message' => 'Database connection successful'
            ];
        } catch (Exception $e) {
            return [
                'status' => 'down',
                'message' => 'Database connection failed: ' . $e->getMessage()
            ];
        }
    }
}
?>
