<?php
require_once '../shared/components/UIComponents.php';
require_once '../shared/classes/DataExchangeService.php';
require_once 'models/Employee.php';

$employeeModel = new Employee();
$dataExchange = new DataExchangeService();
$employees = $employeeModel->findAll();
$departments = $employeeModel->getDepartments();
$customers = $dataExchange->getCustomers('active'); // Get active customers
$maintenanceRequests = $dataExchange->getMaintenanceRequests('open'); // Get open maintenance requests

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create_employee';
    
    switch ($action) {
        case 'create_employee':
            $data = [
                'employee_id' => $_POST['employee_id'],
                'first_name' => $_POST['first_name'],
                'last_name' => $_POST['last_name'],
                'email' => $_POST['email'],
                'phone' => $_POST['phone'],
                'department' => $_POST['department'],
                'position' => $_POST['position'],
                'salary' => $_POST['salary'],
                'hire_date' => $_POST['hire_date'],
                'status' => $_POST['status']
            ];
            
            if ($employeeModel->create($data)) {
                header('Location: index.php?success=Employee created successfully');
                exit;
            }
            break;
            
        case 'assign_customer':
            $assignmentData = [
                'employee_id' => (int)$_POST['employee_id'],
                'customer_id' => (int)$_POST['customer_id'],
                'assignment_type' => $_POST['assignment_type'],
                'notes' => $_POST['notes'],
                'assigned_date' => date('Y-m-d H:i:s')
            ];
            
            if ($dataExchange->assignCustomerToEmployee($assignmentData)) {
                header('Location: index.php?success=Customer assigned successfully');
                exit;
            }
            break;
            
        case 'assign_maintenance':
            $assignmentData = [
                'employee_id' => (int)$_POST['employee_id'],
                'maintenance_id' => (int)$_POST['maintenance_id'],
                'role' => $_POST['role'],
                'assigned_date' => date('Y-m-d H:i:s')
            ];
            
            if ($dataExchange->assignMaintenanceToEmployee($assignmentData)) {
                header('Location: index.php?success=Maintenance request assigned successfully');
                exit;
            }
            break;
    }
}

echo UIComponents::getHeader('Employee Management System', 'employee-system');
?>

<div class="container mx-auto p-6">
    <!-- Header Section -->
    <div class="mb-8">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="text-3xl font-bold text-gray-800">
                    <i class="bi bi-person-badge mr-3"></i>Employee Management
                </h2>
                <p class="text-gray-600 mt-2">Manage employee records and information</p>
            </div>
            <div class="space-x-2">
                <?= UIComponents::getButton('Add New Employee', '#', 'primary', 'plus-lg') ?>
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
                    <p class="text-sm text-gray-600">Total Employees</p>
                    <p class="text-2xl font-bold text-gray-800"><?= count($employees) ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-check-circle text-green-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Active Employees</p>
                    <p class="text-2xl font-bold text-gray-800">
                        <?= count(array_filter($employees, fn($e) => $e['status'] === 'active')) ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-building text-purple-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Departments</p>
                    <p class="text-2xl font-bold text-gray-800"><?= count($departments) ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-currency-dollar text-green-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Avg Salary</p>
                    <p class="text-2xl font-bold text-gray-800">
                        $<?= number_format(array_sum(array_column($employees, 'salary')) / count($employees)) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Employee List -->
    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-800">Employee List</h3>
                <div class="flex space-x-2">
                    <input type="text" placeholder="Search employees..." 
                           class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <select class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= htmlspecialchars($dept) ?>"><?= htmlspecialchars($dept) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <?php
            $headers = ['Employee ID', 'Name', 'Department', 'Position', 'Salary', 'Status', 'Hire Date'];
            $rows = [];
            
            foreach ($employees as $employee) {
                $rows[] = [
                    'id' => $employee['id'],
                    'data' => [
                        htmlspecialchars($employee['employee_id']),
                        htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']),
                        htmlspecialchars($employee['department']),
                        htmlspecialchars($employee['position']),
                        '$' . number_format($employee['salary']),
                        UIComponents::getStatusBadge($employee['status']),
                        date('M d, Y', strtotime($employee['hire_date']))
                    ]
                ];
            }
            
            $actions = [
                ['url' => 'javascript:void(0)', 'onclick' => 'assignCustomer({id})', 'icon' => 'person-plus', 'color' => 'blue', 'title' => 'Assign Customer'],
                ['url' => 'javascript:void(0)', 'onclick' => 'assignMaintenance({id})', 'icon' => 'tools', 'color' => 'orange', 'title' => 'Assign Maintenance'],
                ['url' => 'javascript:void(0)', 'onclick' => 'viewAssignments({id})', 'icon' => 'eye', 'color' => 'green', 'title' => 'View Assignments'],
                ['url' => 'edit.php?id={id}', 'icon' => 'pencil', 'color' => 'purple'],
                ['url' => 'delete.php?id={id}', 'icon' => 'trash', 'color' => 'red']
            ];
            
            echo UIComponents::getTable($headers, $rows, $actions);
            ?>
        </div>
    </div>

    <!-- Add Employee Modal -->
    <div id="addEmployeeModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50"> 
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-2xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Add New Employee</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="create_employee">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Employee ID</label>
                            <input type="text" name="employee_id" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Status</label>
                            <select name="status" 
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="terminated">Terminated</option>
                            </select>
                        </div>
                        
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
                            <label class="block text-sm font-medium text-gray-700">Department</label>
                            <input type="text" name="department" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Position</label>
                            <input type="text" name="position" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Salary</label>
                            <input type="number" name="salary" step="0.01" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Hire Date</label>
                            <input type="date" name="hire_date" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-2 mt-6">
                        <button type="button" onclick="closeModal()" 
                                class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            Add Employee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Customer Assignment Modal -->
    <div id="customerAssignmentModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-lg shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Assign Customer to Employee</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="assign_customer">
                    <input type="hidden" name="employee_id" id="assignEmployeeId">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Employee</label>
                        <input type="text" id="assignEmployeeName" readonly 
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Select Customer</label>
                        <select name="customer_id" required 
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Choose a customer...</option>
                            <?php foreach ($customers as $customer): ?>
                                <option value="<?= $customer['id'] ?>">
                                    <?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?> 
                                    (<?= htmlspecialchars($customer['email']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Assignment Type</label>
                        <select name="assignment_type" required 
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Select type...</option>
                            <option value="account_manager">Account Manager</option>
                            <option value="support_contact">Support Contact</option>
                            <option value="sales_representative">Sales Representative</option>
                            <option value="project_coordinator">Project Coordinator</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Notes</label>
                        <textarea name="notes" rows="3" 
                                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                    
                    <div class="flex justify-end space-x-2">
                        <button type="button" onclick="closeCustomerAssignmentModal()" 
                                class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            Assign Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Maintenance Assignment Modal -->
    <div id="maintenanceAssignmentModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-lg shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Assign Maintenance Request to Employee</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="assign_maintenance">
                    <input type="hidden" name="employee_id" id="assignMaintenanceEmployeeId">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Employee</label>
                        <input type="text" id="assignMaintenanceEmployeeName" readonly 
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Select Maintenance Request</label>
                        <select name="maintenance_id" required 
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Choose a request...</option>
                            <?php foreach ($maintenanceRequests as $request): ?>
                                <option value="<?= $request['id'] ?>">
                                    #<?= $request['id'] ?> - <?= htmlspecialchars($request['title']) ?>
                                    (<?= ucfirst($request['priority']) ?> Priority)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Role</label>
                        <select name="role" required 
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Select role...</option>
                            <option value="assigned_technician">Assigned Technician</option>
                            <option value="supervisor">Supervisor</option>
                            <option value="coordinator">Coordinator</option>
                            <option value="inspector">Inspector</option>
                        </select>
                    </div>
                    
                    <div class="flex justify-end space-x-2">
                        <button type="button" onclick="closeMaintenanceAssignmentModal()" 
                                class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-700">
                            Assign Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- View Assignments Modal -->
    <div id="viewAssignmentsModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Employee Assignments</h3>
                <div id="assignmentsContent">
                    <!-- Content will be loaded via AJAX -->
                </div>
                <div class="flex justify-end mt-6">
                    <button type="button" onclick="closeViewAssignmentsModal()" 
                            class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const employees = <?= json_encode($employees) ?>;

function openModal() {
    document.getElementById('addEmployeeModal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('addEmployeeModal').classList.add('hidden');
}

function assignCustomer(employeeId) {
    const employee = employees.find(e => e.id == employeeId);
    if (employee) {
        document.getElementById('assignEmployeeId').value = employeeId;
        document.getElementById('assignEmployeeName').value = employee.first_name + ' ' + employee.last_name;
        document.getElementById('customerAssignmentModal').classList.remove('hidden');
    }
}

function closeCustomerAssignmentModal() {
    document.getElementById('customerAssignmentModal').classList.add('hidden');
}

function assignMaintenance(employeeId) {
    const employee = employees.find(e => e.id == employeeId);
    if (employee) {
        document.getElementById('assignMaintenanceEmployeeId').value = employeeId;
        document.getElementById('assignMaintenanceEmployeeName').value = employee.first_name + ' ' + employee.last_name;
        document.getElementById('maintenanceAssignmentModal').classList.remove('hidden');
    }
}

function closeMaintenanceAssignmentModal() {
    document.getElementById('maintenanceAssignmentModal').classList.add('hidden');
}

function viewAssignments(employeeId) {
    const employee = employees.find(e => e.id == employeeId);
    if (employee) {
        // Load assignments via AJAX
        fetch('get_assignments.php?employee_id=' + employeeId)
            .then(response => response.text())
            .then(data => {
                document.getElementById('assignmentsContent').innerHTML = data;
                document.getElementById('viewAssignmentsModal').classList.remove('hidden');
            })
            .catch(error => {
                console.error('Error loading assignments:', error);
                document.getElementById('assignmentsContent').innerHTML = '<p class="text-red-600">Error loading assignments.</p>';
                document.getElementById('viewAssignmentsModal').classList.remove('hidden');
            });
    }
}

function closeViewAssignmentsModal() {
    document.getElementById('viewAssignmentsModal').classList.add('hidden');
}

// Show modal when Add Employee button is clicked
document.querySelector('a[href="#"]').addEventListener('click', function(e) {
    e.preventDefault();
    openModal();
});
</script>

<?php echo UIComponents::getFooter(); ?>
