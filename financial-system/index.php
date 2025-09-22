<?php
require_once '../shared/components/UIComponents.php';
require_once '../shared/classes/DataExchangeService.php';
require_once 'models/Transaction.php';

$transactionModel = new Transaction();
$dataExchange = new DataExchangeService();

// Get cross-system data for integration
$hotelReservations = $dataExchange->getReservations();
$restaurantOrders = $dataExchange->getOrders();
$inventoryProducts = $dataExchange->getProducts();
$maintenanceRequests = $dataExchange->getMaintenanceRequests();
$events = $dataExchange->getEvents();

// Handle form submissions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $data = [
                    'transaction_type' => $_POST['transaction_type'],
                    'amount' => (float)$_POST['amount'],
                    'description' => $_POST['description'],
                    'category' => $_POST['category'],
                    'transaction_date' => $_POST['transaction_date'],
                    'reference_number' => $_POST['reference_number'],
                    'status' => $_POST['status']
                ];
                
                if ($transactionModel->create($data)) {
                    $message = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Transaction created successfully!</div>';
                }
                break;
                
            case 'update':
                $transactionId = $_POST['transaction_id'];
                $data = [
                    'transaction_type' => $_POST['transaction_type'],
                    'amount' => (float)$_POST['amount'],
                    'description' => $_POST['description'],
                    'category' => $_POST['category'],
                    'transaction_date' => $_POST['transaction_date'],
                    'reference_number' => $_POST['reference_number'],
                    'status' => $_POST['status']
                ];
                
                if ($transactionModel->update($transactionId, $data)) {
                    $message = '<div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded mb-4">Transaction updated successfully!</div>';
                }
                break;
                
            case 'delete':
                if ($transactionModel->delete($_POST['transaction_id'])) {
                    $message = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">Transaction deleted successfully!</div>';
                }
                break;
                
            case 'create_from_system':
                $systemType = $_POST['system_type'];
                $referenceId = $_POST['reference_id'];
                $amount = (float)$_POST['amount'];
                $description = $_POST['description'];
                
                $data = [
                    'transaction_type' => $_POST['transaction_type'],
                    'amount' => $amount,
                    'description' => $description,
                    'category' => $_POST['category'],
                    'transaction_date' => date('Y-m-d'),
                    'reference_number' => $systemType . '-' . $referenceId . '-' . date('Ymd'),
                    'status' => 'completed'
                ];
                
                if ($transactionModel->create($data)) {
                    $message = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Transaction from ' . ucfirst($systemType) . ' system created successfully!</div>';
                }
                break;
        }
    }
}

$transactions = $transactionModel->findAll();
$totalIncome = $transactionModel->getTotalIncome();
$totalExpenses = $transactionModel->getTotalExpenses();

echo UIComponents::getHeader('Financial Management System', 'financial-system');
?>

<div class="container mx-auto p-6">
    <?= $message ?>
    
    <div class="mb-8">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="text-3xl font-bold text-gray-800">
                    <i class="bi bi-graph-up mr-3"></i>Financial Management
                </h2>
                <p class="text-gray-600 mt-2">Track income, expenses and financial health</p>
            </div>
            <div class="space-x-2">
                <button onclick="openAddModal()" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <i class="bi bi-plus-lg mr-2"></i>Add Transaction
                </button>
                <?= UIComponents::getButton('Generate Report', '#', 'secondary', 'file-earmark-text') ?>
            </div>
        </div>
    </div>

    <!-- Financial Overview -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-arrow-up-circle text-green-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Total Income</p>
                    <p class="text-2xl font-bold text-green-600">$<?= number_format($totalIncome, 2) ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-arrow-down-circle text-red-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Total Expenses</p>
                    <p class="text-2xl font-bold text-red-600">$<?= number_format($totalExpenses, 2) ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-calculator text-blue-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Net Profit</p>
                    <p class="text-2xl font-bold text-<?= ($totalIncome - $totalExpenses) >= 0 ? 'green' : 'red' ?>-600">
                        $<?= number_format($totalIncome - $totalExpenses, 2) ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-file-text text-purple-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Total Transactions</p>
                    <p class="text-2xl font-bold text-gray-800"><?= count($transactions) ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Cross-System Revenue Tracking -->
    <div class="bg-white rounded-lg shadow-md mb-6">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Revenue Sources & Auto-Transaction Creation</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                
                <!-- Hotel Revenue -->
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-medium text-gray-800">Hotel Bookings</h4>
                        <i class="bi bi-building text-blue-600"></i>
                    </div>
                    <p class="text-sm text-gray-600 mb-2"><?= count($hotelReservations) ?> reservations</p>
                    <?php 
                    $hotelRevenue = array_sum(array_column($hotelReservations, 'total_amount'));
                    ?>
                    <p class="text-lg font-bold text-green-600">$<?= number_format($hotelRevenue, 2) ?></p>
                    <button onclick="createTransactionsFromSystem('hotel')" 
                            class="mt-2 text-xs bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600">
                        Create Transactions
                    </button>
                </div>
                
                <!-- Restaurant Revenue -->
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-medium text-gray-800">Restaurant Orders</h4>
                        <i class="bi bi-cup-hot text-orange-600"></i>
                    </div>
                    <p class="text-sm text-gray-600 mb-2"><?= count($restaurantOrders) ?> orders</p>
                    <?php 
                    $restaurantRevenue = array_sum(array_column($restaurantOrders, 'total_amount'));
                    ?>
                    <p class="text-lg font-bold text-green-600">$<?= number_format($restaurantRevenue, 2) ?></p>
                    <button onclick="createTransactionsFromSystem('restaurant')" 
                            class="mt-2 text-xs bg-orange-500 text-white px-2 py-1 rounded hover:bg-orange-600">
                        Create Transactions
                    </button>
                </div>
                
                <!-- Inventory Costs -->
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-medium text-gray-800">Inventory Costs</h4>
                        <i class="bi bi-boxes text-purple-600"></i>
                    </div>
                    <p class="text-sm text-gray-600 mb-2"><?= count($inventoryProducts) ?> products</p>
                    <?php 
                    $inventoryCosts = array_sum(array_map(fn($p) => $p['stock_quantity'] * $p['unit_price'], $inventoryProducts));
                    ?>
                    <p class="text-lg font-bold text-red-600">$<?= number_format($inventoryCosts, 2) ?></p>
                    <button onclick="createTransactionsFromSystem('inventory')" 
                            class="mt-2 text-xs bg-purple-500 text-white px-2 py-1 rounded hover:bg-purple-600">
                        Create Transactions
                    </button>
                </div>
                
                <!-- Maintenance Costs -->
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-medium text-gray-800">Maintenance Costs</h4>
                        <i class="bi bi-tools text-red-600"></i>
                    </div>
                    <p class="text-sm text-gray-600 mb-2"><?= count($maintenanceRequests) ?> requests</p>
                    <?php 
                    $maintenanceCosts = array_sum(array_column($maintenanceRequests, 'cost'));
                    ?>
                    <p class="text-lg font-bold text-red-600">$<?= number_format($maintenanceCosts, 2) ?></p>
                    <button onclick="createTransactionsFromSystem('maintenance')" 
                            class="mt-2 text-xs bg-red-500 text-white px-2 py-1 rounded hover:bg-red-600">
                        Create Transactions
                    </button>
                </div>
                
            </div>
        </div>
    </div>

    <!-- Transaction List -->
    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-800">Recent Transactions</h3>
                <div class="flex space-x-2">
                    <select class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Types</option>
                        <option value="income">Income</option>
                        <option value="expense">Expense</option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <?php
            $headers = ['Date', 'Description', 'Type', 'Category', 'Amount', 'Status', 'Actions'];
            $rows = [];
            
            foreach ($transactions as $transaction) {
                $typeColor = $transaction['transaction_type'] === 'income' ? 'text-green-600' : 'text-red-600';
                $amountPrefix = $transaction['transaction_type'] === 'income' ? '+' : '-';
                
                $rows[] = [
                    'id' => $transaction['id'],
                    'data' => [
                        date('M d, Y', strtotime($transaction['transaction_date'])),
                        htmlspecialchars($transaction['description']),
                        '<span class="' . $typeColor . '">' . ucfirst($transaction['transaction_type']) . '</span>',
                        htmlspecialchars($transaction['category']),
                        '<span class="' . $typeColor . '">' . $amountPrefix . '$' . number_format($transaction['amount'], 2) . '</span>',
                        UIComponents::getStatusBadge($transaction['status']),
                        '<div class="flex space-x-2">
                            <button onclick="editTransaction(' . $transaction['id'] . ')" class="text-blue-600 hover:text-blue-900">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button onclick="deleteTransaction(' . $transaction['id'] . ')" class="text-red-600 hover:text-red-900">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>'
                    ]
                ];
            }
            
            echo UIComponents::getTable($headers, $rows, []);
            ?>
        </div>
    </div>

    <!-- Add Transaction Modal -->
    <div id="transactionModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-2xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 id="modalTitle" class="text-lg font-medium text-gray-900 mb-4">Add New Transaction</h3>
                <form method="POST" id="transactionForm">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="transaction_id" id="transactionId">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Transaction Type</label>
                            <select name="transaction_type" id="transaction_type" required 
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="income">Income</option>
                                <option value="expense">Expense</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Amount</label>
                            <input type="number" name="amount" id="amount" step="0.01" min="0" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Description</label>
                            <textarea name="description" id="description" rows="3" required 
                                      class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Category</label>
                            <input type="text" name="category" id="category" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Transaction Date</label>
                            <input type="date" name="transaction_date" id="transaction_date" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Reference Number</label>
                            <input type="text" name="reference_number" id="reference_number" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Status</label>
                            <select name="status" id="status" 
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="pending">Pending</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-2 mt-6">
                        <button type="button" onclick="closeModal()" 
                                class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            Save Transaction
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Create Transactions from System Modal -->
    <div id="systemTransactionModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 id="systemModalTitle" class="text-lg font-medium text-gray-900 mb-4">Create Transactions from System</h3>
                <div id="systemTransactionContent">
                    <!-- Content will be loaded dynamically -->
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="closeSystemModal()" 
                            class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="button" onclick="submitSystemTransactions()" 
                            class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        Create Selected Transactions
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const transactionData = <?= json_encode($transactions) ?>;

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New Transaction';
    document.getElementById('formAction').value = 'create';
    document.getElementById('transactionForm').reset();
    document.getElementById('transaction_date').value = new Date().toISOString().split('T')[0];
    document.getElementById('transactionModal').classList.remove('hidden');
}

function editTransaction(id) {
    const transaction = transactionData.find(t => t.id == id);
    if (transaction) {
        document.getElementById('modalTitle').textContent = 'Edit Transaction';
        document.getElementById('formAction').value = 'update';
        document.getElementById('transactionId').value = transaction.id;
        document.getElementById('transaction_type').value = transaction.transaction_type;
        document.getElementById('amount').value = transaction.amount;
        document.getElementById('description').value = transaction.description;
        document.getElementById('category').value = transaction.category;
        document.getElementById('transaction_date').value = transaction.transaction_date;
        document.getElementById('reference_number').value = transaction.reference_number;
        document.getElementById('status').value = transaction.status;
        document.getElementById('transactionModal').classList.remove('hidden');
    }
}

function deleteTransaction(id) {
    if (confirm('Are you sure you want to delete this transaction?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="transaction_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function closeModal() {
    document.getElementById('transactionModal').classList.add('hidden');
}

function createTransactionsFromSystem(systemType) {
    document.getElementById('systemModalTitle').textContent = `Create Transactions from ${systemType.charAt(0).toUpperCase() + systemType.slice(1)} System`;
    
    // Load system-specific transaction options
    fetch(`get_system_transactions.php?system=${systemType}`)
        .then(response => response.text())
        .then(data => {
            document.getElementById('systemTransactionContent').innerHTML = data;
            document.getElementById('systemTransactionModal').classList.remove('hidden');
        })
        .catch(error => {
            console.error('Error loading system transactions:', error);
            alert('Error loading system data');
        });
}

function closeSystemModal() {
    document.getElementById('systemTransactionModal').classList.add('hidden');
}

function submitSystemTransactions() {
    const selectedItems = document.querySelectorAll('input[name="selected_items[]"]:checked');
    if (selectedItems.length === 0) {
        alert('Please select at least one item to create transactions for.');
        return;
    }
    
    const systemType = document.getElementById('systemTransactionModal').dataset.systemType || 
                      document.getElementById('systemModalTitle').textContent.toLowerCase().split(' ')[3];
    
    selectedItems.forEach(item => {
        const itemData = JSON.parse(item.dataset.item);
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="create_from_system">
            <input type="hidden" name="system_type" value="${systemType}">
            <input type="hidden" name="reference_id" value="${itemData.id}">
            <input type="hidden" name="amount" value="${itemData.amount}">
            <input type="hidden" name="description" value="${itemData.description}">
            <input type="hidden" name="transaction_type" value="${itemData.type}">
            <input type="hidden" name="category" value="${itemData.category}">
        `;
        document.body.appendChild(form);
        form.submit();
    });
}
</script>

<?php echo UIComponents::getFooter(); ?>
