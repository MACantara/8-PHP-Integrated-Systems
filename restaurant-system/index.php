<?php
require_once '../shared/config/config.php';
require_once '../shared/components/UIComponents.php';
require_once 'models/RestaurantModel.php';
require_once '../shared/classes/DataExchangeService.php';

$menuModel = new MenuItem();
$orderModel = new Order();
$dataExchange = new DataExchangeService();

// Handle form submissions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_order':
                $orderItems = json_decode($_POST['order_items'], true);
                $totalAmount = 0;
                
                // Calculate total amount
                foreach ($orderItems as $item) {
                    $menuItem = $menuModel->findById($item['id']);
                    $totalAmount += $menuItem['price'] * $item['quantity'];
                }
                
                $data = [
                    'table_number' => (int)$_POST['table_number'],
                    'customer_name' => $_POST['customer_name'],
                    'order_items' => $_POST['order_items'],
                    'total_amount' => $totalAmount,
                    'status' => 'pending'
                ];
                
                if ($orderModel->create($data)) {
                    // Create financial transaction for the order
                    $dataExchange->createTransaction(
                        'income',
                        $totalAmount,
                        "Restaurant order - Table {$_POST['table_number']} - {$_POST['customer_name']}",
                        'Restaurant Revenue',
                        'ORD-' . time()
                    );
                    
                    $message = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Order created successfully!</div>';
                }
                break;
                
            case 'update_order_status':
                $orderId = $_POST['order_id'];
                $newStatus = $_POST['new_status'];
                $data = ['status' => $newStatus];
                
                if ($newStatus === 'served') {
                    $data['completed_at'] = date('Y-m-d H:i:s');
                }
                
                if ($orderModel->update($orderId, $data)) {
                    $message = '<div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded mb-4">Order status updated successfully!</div>';
                }
                break;
                
            case 'create_menu_item':
                $data = [
                    'name' => $_POST['name'],
                    'description' => $_POST['description'],
                    'category' => $_POST['category'],
                    'price' => (float)$_POST['price'],
                    'ingredients' => $_POST['ingredients'],
                    'preparation_time' => (int)$_POST['preparation_time'],
                    'available' => isset($_POST['available']) ? 1 : 0
                ];
                
                if ($menuModel->create($data)) {
                    $message = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Menu item created successfully!</div>';
                }
                break;
        }
    }
}

$menuItems = $menuModel->findAll();
$orders = $orderModel->findAll();
$todaysRevenue = $orderModel->getTodaysRevenue();
$customers = $dataExchange->getCustomers('active'); // Get customers for quick selection

echo UIComponents::getHeader('Restaurant Management System', 'restaurant-system');
?>

<div class="container mx-auto p-6">
    <?= $message ?>
    
    <div class="mb-8">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="text-3xl font-bold text-gray-800">
                    <i class="bi bi-cup-hot mr-3"></i>Restaurant Management
                </h2>
                <p class="text-gray-600 mt-2">Manage menu items and orders</p>
            </div>
            <div class="space-x-2">
                <button onclick="openOrderModal()" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <i class="bi bi-plus-lg mr-2"></i>New Order
                </button>
                <button onclick="openMenuModal()" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">
                    <i class="bi bi-list-ul mr-2"></i>Add Menu Item
                </button>
            </div>
        </div>
    </div>

    <!-- Restaurant Overview -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-journal-text text-blue-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Menu Items</p>
                    <p class="text-2xl font-bold text-gray-800"><?= count($menuItems) ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-receipt text-orange-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Active Orders</p>
                    <p class="text-2xl font-bold text-orange-600">
                        <?= count(array_filter($orders, fn($o) => in_array($o['status'], ['pending', 'preparing', 'ready']))) ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-currency-dollar text-green-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Today's Revenue</p>
                    <p class="text-2xl font-bold text-green-600">$<?= number_format($todaysRevenue, 2) ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-check-circle text-purple-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Completed Orders</p>
                    <p class="text-2xl font-bold text-gray-800">
                        <?= count(array_filter($orders, fn($o) => $o['status'] === 'served')) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Orders -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800">Active Orders</h3>
            </div>
            
            <div class="p-6">
                <?php
                $activeOrders = array_filter($orders, fn($o) => in_array($o['status'], ['pending', 'preparing', 'ready']));
                if (count($activeOrders) > 0):
                ?>
                <div class="space-y-4">
                    <?php foreach (array_slice($activeOrders, 0, 5) as $order): ?>
                    <div class="flex justify-between items-center p-4 bg-gray-50 rounded-lg">
                        <div>
                            <div class="font-medium">Table <?= $order['table_number'] ?></div>
                            <div class="text-sm text-gray-600"><?= htmlspecialchars($order['customer_name']) ?></div>
                            <div class="text-sm text-gray-500"><?= date('H:i', strtotime($order['order_date'])) ?></div>
                        </div>
                        <div class="text-right">
                            <div class="font-medium">$<?= number_format($order['total_amount'], 2) ?></div>
                            <?= UIComponents::getStatusBadge($order['status']) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-600 text-center py-8">No active orders</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Menu Categories -->
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800">Menu Categories</h3>
            </div>
            
            <div class="p-6">
                <?php
                $categories = ['appetizer', 'main_course', 'dessert', 'beverage'];
                $categoryIcons = [
                    'appetizer' => 'egg-fried',
                    'main_course' => 'bowl-hot',
                    'dessert' => 'cake',
                    'beverage' => 'cup-hot'
                ];
                ?>
                <div class="grid grid-cols-2 gap-4">
                    <?php foreach ($categories as $category): ?>
                    <?php $categoryCount = count(array_filter($menuItems, fn($item) => $item['category'] === $category)); ?>
                    <div class="p-4 border border-gray-200 rounded-lg text-center hover:bg-gray-50 cursor-pointer">
                        <i class="bi bi-<?= $categoryIcons[$category] ?> text-2xl text-blue-600 mb-2"></i>
                        <div class="font-medium"><?= ucwords(str_replace('_', ' ', $category)) ?></div>
                        <div class="text-sm text-gray-600"><?= $categoryCount ?> items</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Recent Orders</h3>
        </div>
        
        <div class="p-6">
            <?php
            $headers = ['Order Time', 'Table', 'Customer', 'Amount', 'Status', 'Completed', 'Actions'];
            $rows = [];
            
            foreach (array_slice($orders, 0, 10) as $order) {
                $statusButtons = '';
                if ($order['status'] === 'pending') {
                    $statusButtons = '<button onclick="updateOrderStatus(' . $order['id'] . ', \'preparing\')" class="text-orange-600 hover:text-orange-900 mr-2" title="Start Preparing">
                        <i class="bi bi-play-circle"></i>
                    </button>';
                } elseif ($order['status'] === 'preparing') {
                    $statusButtons = '<button onclick="updateOrderStatus(' . $order['id'] . ', \'ready\')" class="text-blue-600 hover:text-blue-900 mr-2" title="Mark Ready">
                        <i class="bi bi-check-circle"></i>
                    </button>';
                } elseif ($order['status'] === 'ready') {
                    $statusButtons = '<button onclick="updateOrderStatus(' . $order['id'] . ', \'served\')" class="text-green-600 hover:text-green-900 mr-2" title="Mark Served">
                        <i class="bi bi-check2-circle"></i>
                    </button>';
                }
                
                $rows[] = [
                    'id' => $order['id'],
                    'data' => [
                        date('M d, H:i', strtotime($order['order_date'])),
                        'Table ' . $order['table_number'],
                        htmlspecialchars($order['customer_name']),
                        '$' . number_format($order['total_amount'], 2),
                        UIComponents::getStatusBadge($order['status']),
                        $order['completed_at'] ? date('H:i', strtotime($order['completed_at'])) : '-',
                        '<div class="flex items-center">' . $statusButtons . '
                            <button onclick="viewOrderDetails(' . $order['id'] . ')" class="text-blue-600 hover:text-blue-900">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>'
                    ]
                ];
            }
            
            echo UIComponents::getTable($headers, $rows, []);
            ?>
        </div>
    </div>

    <!-- New Order Modal -->
    <div id="orderModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-5 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">New Order</h3>
                <form method="POST" id="orderForm">
                    <input type="hidden" name="action" value="create_order">
                    <input type="hidden" name="order_items" id="order_items">
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="md:col-span-1">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Table Number</label>
                                    <input type="number" name="table_number" id="table_number" min="1" required 
                                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Customer Name</label>
                                    <input type="text" name="customer_name" id="customer_name" required 
                                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    
                                    <select onchange="selectCustomerForOrder(this)" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                                        <option value="">Select existing customer...</option>
                                        <?php foreach ($customers as $customer): ?>
                                            <option value="<?= htmlspecialchars($customer['name']) ?>">
                                                <?= htmlspecialchars($customer['name']) ?> (<?= htmlspecialchars($customer['company']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="bg-gray-50 p-4 rounded-md">
                                    <h4 class="font-medium mb-2">Order Summary</h4>
                                    <div id="orderSummary" class="space-y-2 mb-3">
                                        <p class="text-gray-600">No items selected</p>
                                    </div>
                                    <div class="border-t pt-2">
                                        <div class="flex justify-between font-bold">
                                            <span>Total:</span>
                                            <span id="orderTotal">$0.00</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="md:col-span-2">
                            <h4 class="font-medium mb-4">Menu Items</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 max-h-96 overflow-y-auto">
                                <?php 
                                $categories = ['appetizer', 'main_course', 'dessert', 'beverage'];
                                foreach ($categories as $category): 
                                    $categoryItems = array_filter($menuItems, fn($item) => $item['category'] === $category && $item['available']);
                                    if (!empty($categoryItems)):
                                ?>
                                    <div class="col-span-2">
                                        <h5 class="font-medium text-lg text-gray-800 mb-2 border-b pb-1">
                                            <?= ucwords(str_replace('_', ' ', $category)) ?>
                                        </h5>
                                    </div>
                                    <?php foreach ($categoryItems as $item): ?>
                                        <div class="border rounded-lg p-3 hover:bg-gray-50 cursor-pointer" onclick="addToOrder(<?= $item['id'] ?>, '<?= htmlspecialchars($item['name']) ?>', <?= $item['price'] ?>)">
                                            <div class="flex justify-between items-start">
                                                <div class="flex-1">
                                                    <h6 class="font-medium"><?= htmlspecialchars($item['name']) ?></h6>
                                                    <p class="text-sm text-gray-600"><?= htmlspecialchars($item['description']) ?></p>
                                                    <p class="text-xs text-gray-500"><?= $item['preparation_time'] ?> min</p>
                                                </div>
                                                <div class="text-right">
                                                    <span class="font-bold text-green-600">$<?= number_format($item['price'], 2) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-2 mt-6">
                        <button type="button" onclick="closeOrderModal()" 
                                class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                            Cancel
                        </button>
                        <button type="submit" id="submitOrder" disabled 
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:bg-gray-400">
                            Place Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Menu Item Modal -->
    <div id="menuModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-2xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Add Menu Item</h3>
                <form method="POST" id="menuForm">
                    <input type="hidden" name="action" value="create_menu_item">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Item Name</label>
                            <input type="text" name="name" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Description</label>
                            <textarea name="description" rows="3" 
                                      class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Category</label>
                            <select name="category" required 
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="appetizer">Appetizer</option>
                                <option value="main_course">Main Course</option>
                                <option value="dessert">Dessert</option>
                                <option value="beverage">Beverage</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Price</label>
                            <input type="number" name="price" step="0.01" min="0" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Preparation Time (minutes)</label>
                            <input type="number" name="preparation_time" min="1" value="15" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Ingredients</label>
                            <input type="text" name="ingredients" placeholder="Comma separated" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="available" checked class="rounded">
                                <span class="ml-2">Available</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-2 mt-6">
                        <button type="button" onclick="closeMenuModal()" 
                                class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">
                            Add Menu Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let orderItems = [];
const orderData = <?= json_encode($orders) ?>;

function openOrderModal() {
    orderItems = [];
    updateOrderSummary();
    document.getElementById('orderModal').classList.remove('hidden');
}

function openMenuModal() {
    document.getElementById('menuForm').reset();
    document.getElementById('menuModal').classList.remove('hidden');
}

function selectCustomerForOrder(select) {
    if (select.value) {
        document.getElementById('customer_name').value = select.value;
    }
}

function addToOrder(id, name, price) {
    const existingItem = orderItems.find(item => item.id === id);
    if (existingItem) {
        existingItem.quantity++;
    } else {
        orderItems.push({ id, name, price, quantity: 1 });
    }
    updateOrderSummary();
}

function removeFromOrder(id) {
    orderItems = orderItems.filter(item => item.id !== id);
    updateOrderSummary();
}

function updateQuantity(id, quantity) {
    const item = orderItems.find(item => item.id === id);
    if (item) {
        item.quantity = Math.max(1, parseInt(quantity));
        updateOrderSummary();
    }
}

function updateOrderSummary() {
    const summaryDiv = document.getElementById('orderSummary');
    const totalDiv = document.getElementById('orderTotal');
    const submitBtn = document.getElementById('submitOrder');
    
    if (orderItems.length === 0) {
        summaryDiv.innerHTML = '<p class="text-gray-600">No items selected</p>';
        totalDiv.textContent = '$0.00';
        submitBtn.disabled = true;
        return;
    }
    
    let total = 0;
    let html = '';
    
    orderItems.forEach(item => {
        const itemTotal = item.price * item.quantity;
        total += itemTotal;
        html += `
            <div class="flex justify-between items-center text-sm">
                <div class="flex-1">
                    <span>${item.name}</span>
                    <input type="number" value="${item.quantity}" min="1" 
                           onchange="updateQuantity(${item.id}, this.value)"
                           class="w-12 ml-2 px-1 border rounded text-center">
                </div>
                <div class="flex items-center space-x-2">
                    <span>$${itemTotal.toFixed(2)}</span>
                    <button type="button" onclick="removeFromOrder(${item.id})" class="text-red-600 hover:text-red-800">
                        <i class="bi bi-x"></i>
                    </button>
                </div>
            </div>
        `;
    });
    
    summaryDiv.innerHTML = html;
    totalDiv.textContent = `$${total.toFixed(2)}`;
    document.getElementById('order_items').value = JSON.stringify(orderItems);
    submitBtn.disabled = false;
}

function updateOrderStatus(orderId, newStatus) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="update_order_status">
        <input type="hidden" name="order_id" value="${orderId}">
        <input type="hidden" name="new_status" value="${newStatus}">
    `;
    document.body.appendChild(form);
    form.submit();
}

function viewOrderDetails(orderId) {
    const order = orderData.find(o => o.id == orderId);
    if (order) {
        const items = JSON.parse(order.order_items);
        let itemsHtml = items.map(item => `${item.name} x${item.quantity}`).join(', ');
        alert(`Order Details:\nTable: ${order.table_number}\nCustomer: ${order.customer_name}\nItems: ${itemsHtml}\nTotal: $${parseFloat(order.total_amount).toFixed(2)}\nStatus: ${order.status}`);
    }
}

function closeOrderModal() {
    document.getElementById('orderModal').classList.add('hidden');
}

function closeMenuModal() {
    document.getElementById('menuModal').classList.add('hidden');
}
</script>

<?php echo UIComponents::getFooter(); ?>
