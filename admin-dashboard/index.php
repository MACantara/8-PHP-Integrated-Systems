<?php
require_once '../shared/config/config.php';
require_once '../shared/classes/BaseModel.php';
require_once '../shared/components/UIComponents.php';

$healthMonitor = new SystemHealthMonitor();
$systems = [];

// Check health of all systems
foreach (SystemConfig::SYSTEMS as $key => $systemInfo) {
    if ($key !== 'admin-dashboard') {
        $systems[] = $healthMonitor->checkSystemHealth($key);
    }
}

// Check database health
$dbHealth = $healthMonitor->checkDatabaseHealth();

// Get system statistics
try {
    $db = DatabaseConfig::getConnection();
    
    $stats = [
        'customers' => $db->query("SELECT COUNT(*) as count FROM customers")->fetch()['count'],
        'employees' => $db->query("SELECT COUNT(*) as count FROM employees")->fetch()['count'],
        'events' => $db->query("SELECT COUNT(*) as count FROM events")->fetch()['count'],
        'transactions' => $db->query("SELECT COUNT(*) as count FROM transactions")->fetch()['count'],
        'rooms' => $db->query("SELECT COUNT(*) as count FROM rooms")->fetch()['count'],
        'products' => $db->query("SELECT COUNT(*) as count FROM products")->fetch()['count'],
        'maintenance_requests' => $db->query("SELECT COUNT(*) as count FROM maintenance_requests")->fetch()['count'],
        'menu_items' => $db->query("SELECT COUNT(*) as count FROM menu_items")->fetch()['count']
    ];
} catch (Exception $e) {
    $stats = array_fill_keys(['customers', 'employees', 'events', 'transactions', 'rooms', 'products', 'maintenance_requests', 'menu_items'], 0);
}

echo UIComponents::getHeader('System Admin Dashboard');
?>

<div class="container mx-auto p-6">
    <!-- System Overview -->
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">
            <i class="bi bi-speedometer2 mr-2"></i>System Overview
        </h2>
        
        <!-- Database Status -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <i class="bi bi-database text-blue-600 text-2xl mr-3"></i>
                    <div>
                        <h3 class="text-lg font-semibold">Database Connection</h3>
                        <p class="text-gray-600"><?= htmlspecialchars($dbHealth['message']) ?></p>
                    </div>
                </div>
                <?= UIComponents::getStatusBadge($dbHealth['status']) ?>
            </div>
        </div>
        
        <!-- System Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <i class="bi bi-people text-blue-600 text-2xl mr-3"></i>
                    <div>
                        <p class="text-sm text-gray-600">Customers</p>
                        <p class="text-2xl font-bold text-gray-800"><?= number_format($stats['customers']) ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <i class="bi bi-person-badge text-green-600 text-2xl mr-3"></i>
                    <div>
                        <p class="text-sm text-gray-600">Employees</p>
                        <p class="text-2xl font-bold text-gray-800"><?= number_format($stats['employees']) ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <i class="bi bi-calendar-event text-purple-600 text-2xl mr-3"></i>
                    <div>
                        <p class="text-sm text-gray-600">Events</p>
                        <p class="text-2xl font-bold text-gray-800"><?= number_format($stats['events']) ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <i class="bi bi-box text-orange-600 text-2xl mr-3"></i>
                    <div>
                        <p class="text-sm text-gray-600">Products</p>
                        <p class="text-2xl font-bold text-gray-800"><?= number_format($stats['products']) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- System Health Status -->
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">
            <i class="bi bi-activity mr-2"></i>System Health Status
        </h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($systems as $system): ?>
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($system['name']) ?></h3>
                    <?= UIComponents::getStatusBadge($system['status']) ?>
                </div>
                
                <div class="space-y-2 text-sm text-gray-600">
                    <div class="flex justify-between">
                        <span>Port:</span>
                        <span><?= $system['port'] ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span>Response Time:</span>
                        <span><?= $system['response_time'] ?>ms</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Last Checked:</span>
                        <span><?= date('H:i:s', strtotime($system['last_checked'])) ?></span>
                    </div>
                </div>
                
                <div class="mt-4">
                    <?php if ($system['status'] === 'up'): ?>
                        <?= UIComponents::getButton('Access System', $system['url'], 'success', 'box-arrow-up-right') ?>
                    <?php else: ?>
                        <span class="text-red-600 text-sm">
                            <i class="bi bi-exclamation-triangle mr-1"></i>System Unavailable
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">
            <i class="bi bi-lightning-charge mr-2"></i>Quick Actions
        </h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="http://localhost:8001" class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow">
                <div class="text-center">
                    <i class="bi bi-people text-blue-600 text-3xl mb-2"></i>
                    <h3 class="font-semibold text-gray-800">Manage Customers</h3>
                    <p class="text-sm text-gray-600">CRM System</p>
                </div>
            </a>
            
            <a href="http://localhost:8002" class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow">
                <div class="text-center">
                    <i class="bi bi-person-badge text-green-600 text-3xl mb-2"></i>
                    <h3 class="font-semibold text-gray-800">Manage Employees</h3>
                    <p class="text-sm text-gray-600">Employee System</p>
                </div>
            </a>
            
            <a href="http://localhost:8005" class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow">
                <div class="text-center">
                    <i class="bi bi-building text-purple-600 text-3xl mb-2"></i>
                    <h3 class="font-semibold text-gray-800">Hotel Bookings</h3>
                    <p class="text-sm text-gray-600">Reservation System</p>
                </div>
            </a>
            
            <a href="http://localhost:8008" class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow">
                <div class="text-center">
                    <i class="bi bi-cup-hot text-orange-600 text-3xl mb-2"></i>
                    <h3 class="font-semibold text-gray-800">Restaurant Orders</h3>
                    <p class="text-sm text-gray-600">Restaurant System</p>
                </div>
            </a>
        </div>
    </div>
    
    <!-- Refresh Button -->
    <div class="text-center">
        <button onclick="location.reload()" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="bi bi-arrow-clockwise mr-2"></i>Refresh Status
        </button>
    </div>
</div>

<script>
// Auto-refresh every 30 seconds
setInterval(() => {
    location.reload();
}, 30000);
</script>

<?php echo UIComponents::getFooter(); ?>
