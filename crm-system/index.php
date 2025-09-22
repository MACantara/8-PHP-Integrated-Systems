<?php
require_once '../shared/components/UIComponents.php';
require_once '../shared/classes/DataExchangeService.php';
require_once 'models/Customer.php';

$customerModel = new Customer();
$dataExchange = new DataExchangeService();
$customers = $customerModel->findAll();
$employees = $dataExchange->getEmployees(); // Get employees for assignment

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';
    
    switch ($action) {
        case 'create':
            $data = [
                'first_name' => $_POST['first_name'],
                'last_name' => $_POST['last_name'],
                'email' => $_POST['email'],
                'phone' => $_POST['phone'],
                'company' => $_POST['company'],
                'address' => $_POST['address'],
                'status' => $_POST['status']
            ];
            
            if ($customerModel->create($data)) {
                header('Location: index.php?success=Customer created successfully');
                exit;
            }
            break;
            
        case 'assign_employee':
            $customerId = $_POST['customer_id'];
            $employeeId = $_POST['employee_id'];
            
            // Create a note/activity for this assignment
            $employee = $dataExchange->getEmployeeByEmail($_POST['employee_email']);
            if ($employee) {
                $description = "Customer assigned to " . $employee['first_name'] . " " . $employee['last_name'];
                // This could be stored in a customer_activities table
                header('Location: index.php?success=Employee assigned successfully');
                exit;
            }
            break;
    }
}

echo UIComponents::getHeader('Customer Relationship Management System', 'crm-system');
?>

<div class="container mx-auto p-6">
    <!-- Header Section -->
    <div class="mb-8">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="text-3xl font-bold text-gray-800">
                    <i class="bi bi-people mr-3"></i>Customer Management
                </h2>
                <p class="text-gray-600 mt-2">Manage your customer relationships and data</p>
            </div>
            <div class="space-x-2">
                <?= UIComponents::getButton('Add New Customer', '#', 'primary', 'plus-lg') ?>
                <?= UIComponents::getButton('Export Data', '#', 'secondary', 'download') ?>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-people-fill text-blue-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Total Customers</p>
                    <p class="text-2xl font-bold text-gray-800"><?= count($customers) ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-check-circle text-green-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Active Customers</p>
                    <p class="text-2xl font-bold text-gray-800">
                        <?= count(array_filter($customers, fn($c) => $c['status'] === 'active')) ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-eye text-yellow-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Prospects</p>
                    <p class="text-2xl font-bold text-gray-800">
                        <?= count(array_filter($customers, fn($c) => $c['status'] === 'prospect')) ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-x-circle text-red-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Inactive</p>
                    <p class="text-2xl font-bold text-gray-800">
                        <?= count(array_filter($customers, fn($c) => $c['status'] === 'inactive')) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Customer List -->
    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-800">Customer List</h3>
                <div class="flex space-x-2">
                    <input type="text" placeholder="Search customers..." 
                           class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <select class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="prospect">Prospect</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <?php
            $headers = ['Name', 'Email', 'Phone', 'Company', 'Status', 'Created', 'Actions'];
            $rows = [];
            
            foreach ($customers as $customer) {
                $rows[] = [
                    'id' => $customer['id'],
                    'data' => [
                        htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']),
                        htmlspecialchars($customer['email']),
                        htmlspecialchars($customer['phone']),
                        htmlspecialchars($customer['company']),
                        UIComponents::getStatusBadge($customer['status']),
                        date('M d, Y', strtotime($customer['created_at'])),
                        '<div class="flex items-center space-x-2">
                            <button onclick="viewCustomerHistory(' . $customer['id'] . ')" class="text-blue-600 hover:text-blue-900" title="View History">
                                <i class="bi bi-clock-history"></i>
                            </button>
                            <button onclick="assignEmployee(' . $customer['id'] . ')" class="text-green-600 hover:text-green-900" title="Assign Employee">
                                <i class="bi bi-person-plus"></i>
                            </button>
                            <button onclick="editCustomer(' . $customer['id'] . ')" class="text-yellow-600 hover:text-yellow-900" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                        </div>'
                    ]
                ];
            }
            
            echo UIComponents::getTable($headers, $rows, []);
            ?>
        </div>
    </div>

    <!-- Add Customer Modal (Hidden by default) -->
    <div id="addCustomerModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Add New Customer</h3>
                <form method="POST">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">First Name</label>
                                <input type="text" name="first_name" required 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Last Name</label>
                                <input type="text" name="last_name" required 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Email</label>
                            <input type="email" name="email" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Phone</label>
                            <input type="text" name="phone" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Company</label>
                            <input type="text" name="company" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Address</label>
                            <textarea name="address" rows="3" 
                                      class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Status</label>
                            <select name="status" 
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="prospect">Prospect</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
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
                            Add Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Employee Assignment Modal -->
    <div id="employeeModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Assign Employee</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="assign_employee">
                    <input type="hidden" name="customer_id" id="assignCustomerId">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Select Employee</label>
                        <select name="employee_email" required 
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Choose an employee...</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?= htmlspecialchars($employee['email']) ?>">
                                    <?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?> 
                                    (<?= htmlspecialchars($employee['department']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="flex justify-end space-x-2 mt-6">
                        <button type="button" onclick="closeEmployeeModal()" 
                                class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">
                            Assign Employee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Customer History Modal -->
    <div id="historyModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Customer History</h3>
                <div id="historyContent">
                    <div class="text-center py-4">
                        <i class="bi bi-hourglass-split text-4xl text-gray-400"></i>
                        <p class="text-gray-600 mt-2">Loading customer history...</p>
                    </div>
                </div>
                
                <div class="flex justify-end mt-6">
                    <button type="button" onclick="closeHistoryModal()" 
                            class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const customers = <?= json_encode($customers) ?>;

function openModal() {
    document.getElementById('addCustomerModal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('addCustomerModal').classList.add('hidden');
}

function assignEmployee(customerId) {
    document.getElementById('assignCustomerId').value = customerId;
    document.getElementById('employeeModal').classList.remove('hidden');
}

function closeEmployeeModal() {
    document.getElementById('employeeModal').classList.add('hidden');
}

function viewCustomerHistory(customerId) {
    document.getElementById('historyModal').classList.remove('hidden');
    
    // Simulate loading customer history via AJAX
    fetch('get_customer_history.php?id=' + customerId)
        .then(response => response.json())
        .then(data => {
            let historyHtml = '';
            
            if (data.reservations && data.reservations.length > 0) {
                historyHtml += '<div class="mb-6"><h4 class="font-semibold text-lg mb-3">Hotel Reservations</h4>';
                historyHtml += '<div class="overflow-x-auto"><table class="min-w-full bg-white border border-gray-200">';
                historyHtml += '<thead><tr class="bg-gray-50"><th class="px-4 py-2 border">Room</th><th class="px-4 py-2 border">Check-in</th><th class="px-4 py-2 border">Check-out</th><th class="px-4 py-2 border">Status</th></tr></thead><tbody>';
                data.reservations.forEach(reservation => {
                    historyHtml += `<tr><td class="px-4 py-2 border">${reservation.room_number}</td><td class="px-4 py-2 border">${reservation.check_in_date}</td><td class="px-4 py-2 border">${reservation.check_out_date}</td><td class="px-4 py-2 border">${reservation.status}</td></tr>`;
                });
                historyHtml += '</tbody></table></div></div>';
            }
            
            if (data.orders && data.orders.length > 0) {
                historyHtml += '<div class="mb-6"><h4 class="font-semibold text-lg mb-3">Restaurant Orders</h4>';
                historyHtml += '<div class="overflow-x-auto"><table class="min-w-full bg-white border border-gray-200">';
                historyHtml += '<thead><tr class="bg-gray-50"><th class="px-4 py-2 border">Date</th><th class="px-4 py-2 border">Items</th><th class="px-4 py-2 border">Amount</th><th class="px-4 py-2 border">Status</th></tr></thead><tbody>';
                data.orders.forEach(order => {
                    historyHtml += `<tr><td class="px-4 py-2 border">${order.order_date}</td><td class="px-4 py-2 border">${order.order_items}</td><td class="px-4 py-2 border">$${order.total_amount}</td><td class="px-4 py-2 border">${order.status}</td></tr>`;
                });
                historyHtml += '</tbody></table></div></div>';
            }
            
            if (!historyHtml) {
                historyHtml = '<div class="text-center py-8"><i class="bi bi-inbox text-4xl text-gray-400"></i><p class="text-gray-600 mt-2">No history found for this customer.</p></div>';
            }
            
            document.getElementById('historyContent').innerHTML = historyHtml;
        })
        .catch(error => {
            document.getElementById('historyContent').innerHTML = '<div class="text-center py-8"><i class="bi bi-exclamation-triangle text-4xl text-red-400"></i><p class="text-red-600 mt-2">Error loading customer history.</p></div>';
        });
}

function closeHistoryModal() {
    document.getElementById('historyModal').classList.add('hidden');
}

function editCustomer(customerId) {
    const customer = customers.find(c => c.id == customerId);
    if (customer) {
        // Populate edit form (you could create a separate edit modal or reuse the add modal)
        alert('Edit functionality for customer: ' + customer.first_name + ' ' + customer.last_name);
    }
}

// Show modal when Add Customer button is clicked
document.querySelector('a[href="#"]').addEventListener('click', function(e) {
    e.preventDefault();
    openModal();
});
</script>

<?php echo UIComponents::getFooter(); ?>
