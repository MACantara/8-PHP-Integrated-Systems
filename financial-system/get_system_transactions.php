<?php
require_once '../shared/classes/DataExchangeService.php';

$dataExchange = new DataExchangeService();
$systemType = $_GET['system'] ?? 'hotel';

switch ($systemType) {
    case 'hotel':
        $items = $dataExchange->getReservations();
        $title = 'Hotel Reservations';
        $icon = 'building';
        $itemsHtml = '';
        
        foreach ($items as $item) {
            $itemData = [
                'id' => $item['id'],
                'amount' => $item['total_amount'],
                'description' => "Hotel booking: {$item['guest_name']} - Room {$item['room_id']} ({$item['check_in_date']} to {$item['check_out_date']})",
                'type' => 'income',
                'category' => 'hotel_revenue'
            ];
            
            $itemsHtml .= '<div class="flex items-center p-3 border border-gray-200 rounded-lg mb-2">
                <input type="checkbox" name="selected_items[]" value="' . $item['id'] . '" 
                       data-item=\'' . json_encode($itemData) . '\' 
                       class="mr-3 text-blue-600 focus:ring-blue-500">
                <div class="flex-1">
                    <h5 class="font-medium">' . htmlspecialchars($item['guest_name']) . '</h5>
                    <p class="text-sm text-gray-600">Room ' . $item['room_id'] . ' • ' . 
                       date('M d, Y', strtotime($item['check_in_date'])) . ' - ' . 
                       date('M d, Y', strtotime($item['check_out_date'])) . '</p>
                    <p class="text-sm text-green-600 font-medium">$' . number_format($item['total_amount'], 2) . '</p>
                </div>
            </div>';
        }
        break;
        
    case 'restaurant':
        $items = $dataExchange->getOrders();
        $title = 'Restaurant Orders';
        $icon = 'cup-hot';
        $itemsHtml = '';
        
        foreach ($items as $item) {
            $itemData = [
                'id' => $item['id'],
                'amount' => $item['total_amount'],
                'description' => "Restaurant order: {$item['customer_name']} - Table {$item['table_number']} ({$item['order_items']})",
                'type' => 'income',
                'category' => 'restaurant_revenue'
            ];
            
            $itemsHtml .= '<div class="flex items-center p-3 border border-gray-200 rounded-lg mb-2">
                <input type="checkbox" name="selected_items[]" value="' . $item['id'] . '" 
                       data-item=\'' . json_encode($itemData) . '\' 
                       class="mr-3 text-blue-600 focus:ring-blue-500">
                <div class="flex-1">
                    <h5 class="font-medium">' . htmlspecialchars($item['customer_name']) . '</h5>
                    <p class="text-sm text-gray-600">Table ' . $item['table_number'] . ' • ' . 
                       date('M d, Y H:i', strtotime($item['order_date'])) . '</p>
                    <p class="text-sm text-gray-600">' . htmlspecialchars($item['order_items']) . '</p>
                    <p class="text-sm text-green-600 font-medium">$' . number_format($item['total_amount'], 2) . '</p>
                </div>
            </div>';
        }
        break;
        
    case 'inventory':
        $items = $dataExchange->getProducts();
        $title = 'Inventory Purchases';
        $icon = 'boxes';
        $itemsHtml = '';
        
        foreach ($items as $item) {
            $totalCost = $item['stock_quantity'] * $item['unit_price'];
            $itemData = [
                'id' => $item['id'],
                'amount' => $totalCost,
                'description' => "Inventory purchase: {$item['name']} (Qty: {$item['stock_quantity']} @ $" . number_format($item['unit_price'], 2) . ")",
                'type' => 'expense',
                'category' => 'inventory_purchase'
            ];
            
            $itemsHtml .= '<div class="flex items-center p-3 border border-gray-200 rounded-lg mb-2">
                <input type="checkbox" name="selected_items[]" value="' . $item['id'] . '" 
                       data-item=\'' . json_encode($itemData) . '\' 
                       class="mr-3 text-blue-600 focus:ring-blue-500">
                <div class="flex-1">
                    <h5 class="font-medium">' . htmlspecialchars($item['name']) . '</h5>
                    <p class="text-sm text-gray-600">' . htmlspecialchars($item['supplier']) . ' • ' . 
                       $item['stock_quantity'] . ' units @ $' . number_format($item['unit_price'], 2) . '</p>
                    <p class="text-sm text-red-600 font-medium">$' . number_format($totalCost, 2) . '</p>
                </div>
            </div>';
        }
        break;
        
    case 'maintenance':
        $items = $dataExchange->getMaintenanceRequests();
        $title = 'Maintenance Costs';
        $icon = 'tools';
        $itemsHtml = '';
        
        foreach ($items as $item) {
            if ($item['cost'] > 0) {
                $itemData = [
                    'id' => $item['id'],
                    'amount' => $item['cost'],
                    'description' => "Maintenance cost: {$item['title']} - {$item['location']} ({$item['category']})",
                    'type' => 'expense',
                    'category' => 'maintenance_cost'
                ];
                
                $itemsHtml .= '<div class="flex items-center p-3 border border-gray-200 rounded-lg mb-2">
                    <input type="checkbox" name="selected_items[]" value="' . $item['id'] . '" 
                           data-item=\'' . json_encode($itemData) . '\' 
                           class="mr-3 text-blue-600 focus:ring-blue-500">
                    <div class="flex-1">
                        <h5 class="font-medium">' . htmlspecialchars($item['title']) . '</h5>
                        <p class="text-sm text-gray-600">' . htmlspecialchars($item['location']) . ' • ' . 
                           ucfirst($item['priority']) . ' priority</p>
                        <p class="text-sm text-gray-600">' . htmlspecialchars($item['description']) . '</p>
                        <p class="text-sm text-red-600 font-medium">$' . number_format($item['cost'], 2) . '</p>
                    </div>
                </div>';
            }
        }
        break;
        
    default:
        $itemsHtml = '<p class="text-red-600">Invalid system type.</p>';
        break;
}
?>

<div class="space-y-4">
    <div class="flex items-center mb-4">
        <i class="bi bi-<?= $icon ?> text-2xl mr-3"></i>
        <h4 class="text-xl font-semibold"><?= $title ?></h4>
    </div>
    
    <div class="mb-4">
        <button type="button" onclick="selectAllItems()" class="text-sm bg-blue-100 text-blue-800 px-3 py-1 rounded mr-2">
            Select All
        </button>
        <button type="button" onclick="deselectAllItems()" class="text-sm bg-gray-100 text-gray-800 px-3 py-1 rounded">
            Deselect All
        </button>
    </div>
    
    <div class="max-h-96 overflow-y-auto">
        <?= $itemsHtml ?>
    </div>
</div>

<script>
function selectAllItems() {
    document.querySelectorAll('input[name="selected_items[]"]').forEach(cb => cb.checked = true);
}

function deselectAllItems() {
    document.querySelectorAll('input[name="selected_items[]"]').forEach(cb => cb.checked = false);
}

// Store system type for later use
document.getElementById('systemTransactionModal').dataset.systemType = '<?= $systemType ?>';
</script>