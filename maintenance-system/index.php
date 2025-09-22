<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Management - Integrated Systems</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>
<body class="bg-gray-100">
    <?php 
    require_once '../shared/config/config.php';
    require_once '../shared/components/UIComponents.php';
    require_once 'models/Maintenance.php';
    require_once '../shared/classes/DataExchangeService.php';
    
    $maintenance = new Maintenance();
    $dataExchange = new DataExchangeService();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'create_request':
                $data = [
                    'title' => $_POST['title'],
                    'description' => $_POST['description'],
                    'priority' => $_POST['priority'],
                    'category' => $_POST['category'],
                    'location' => $_POST['location'],
                    'requested_by' => $_POST['requested_by'],
                    'equipment_id' => !empty($_POST['equipment_id']) ? (int)$_POST['equipment_id'] : null,
                    'estimated_cost' => !empty($_POST['estimated_cost']) ? (float)$_POST['estimated_cost'] : null
                ];
                
                if ($maintenance->create($data)) {
                    // Notify relevant departments
                    $dataExchange->notifyMaintenanceRequest($data);
                    header('Location: index.php?success=Maintenance request created successfully');
                    exit;
                }
                break;
                
            case 'update_request':
                $requestId = (int)$_POST['request_id'];
                $data = [
                    'title' => $_POST['title'],
                    'description' => $_POST['description'],
                    'priority' => $_POST['priority'],
                    'category' => $_POST['category'],
                    'location' => $_POST['location'],
                    'requested_by' => $_POST['requested_by'],
                    'equipment_id' => !empty($_POST['equipment_id']) ? (int)$_POST['equipment_id'] : null,
                    'estimated_cost' => !empty($_POST['estimated_cost']) ? (float)$_POST['estimated_cost'] : null
                ];
                
                if ($maintenance->update($requestId, $data)) {
                    header('Location: index.php?success=Maintenance request updated successfully');
                    exit;
                }
                break;
                
            case 'update_status':
                $requestId = (int)$_POST['request_id'];
                $newStatus = $_POST['new_status'];
                $assignedTo = $_POST['assigned_to'] ?? null;
                
                $updateData = ['status' => $newStatus];
                if ($assignedTo) $updateData['assigned_to'] = $assignedTo;
                if ($newStatus === 'completed') $updateData['completed_at'] = date('Y-m-d H:i:s');
                
                if ($maintenance->update($requestId, $updateData)) {
                    // Log status change and notify relevant parties
                    $request = $maintenance->findById($requestId);
                    $dataExchange->logMaintenanceStatusChange($request, $newStatus);
                    
                    header('Location: index.php?success=Status updated successfully');
                    exit;
                }
                break;
                
            case 'delete_request':
                $requestId = (int)$_POST['request_id'];
                if ($maintenance->delete($requestId)) {
                    header('Location: index.php?success=Maintenance request deleted successfully');
                    exit;
                }
                break;
        }
    }
    
    // Fetch data
    $requests = $maintenance->findAll();
    $employees = $dataExchange->getEmployees(); // Get employees from employee system
    
    // Get statistics
    $totalRequests = count($requests);
    $pendingRequests = count(array_filter($requests, fn($r) => $r['status'] === 'pending'));
    $inProgressRequests = count(array_filter($requests, fn($r) => $r['status'] === 'in_progress'));
    $completedRequests = count(array_filter($requests, fn($r) => $r['status'] === 'completed'));
    ?>
    
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">Maintenance Management System</h1>
            <div class="space-x-4">
                <button onclick="openRequestModal()" class="bg-green-600 hover:bg-green-700 px-4 py-2 rounded-md">
                    <i class="bi bi-plus"></i> New Request
                </button>
                <a href="../admin-dashboard/" class="hover:text-blue-200">Admin Dashboard</a>
                <a href="/" class="hover:text-blue-200">Home</a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <!-- Success Message -->
        <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-50 border border-green-200 rounded-md p-4 mb-6">
                <div class="flex">
                    <i class="bi bi-check-circle text-green-400"></i>
                    <div class="ml-3">
                        <p class="text-sm text-green-700"><?= htmlspecialchars($_GET['success']) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 rounded-lg">
                        <i class="bi bi-tools text-2xl text-blue-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Requests</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $totalRequests ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-yellow-100 rounded-lg">
                        <i class="bi bi-clock text-2xl text-yellow-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Pending</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $pendingRequests ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-orange-100 rounded-lg">
                        <i class="bi bi-gear text-2xl text-orange-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">In Progress</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $inProgressRequests ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-2 bg-green-100 rounded-lg">
                        <i class="bi bi-check-circle text-2xl text-green-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Completed</p>
                        <p class="text-2xl font-bold text-gray-900"><?= $completedRequests ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Maintenance Requests Table -->
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800">Maintenance Requests</h3>
            </div>
            
            <div class="p-6">
                <?php
                $headers = ['Title', 'Category', 'Priority', 'Location', 'Requested By', 'Assigned To', 'Status', 'Created', 'Actions'];
                $rows = [];
                
                foreach ($requests as $request) {
                    $priorityColors = [
                        'low' => 'bg-green-100 text-green-800',
                        'medium' => 'bg-yellow-100 text-yellow-800',
                        'high' => 'bg-orange-100 text-orange-800',
                        'urgent' => 'bg-red-100 text-red-800'
                    ];
                    
                    $priorityClass = $priorityColors[$request['priority']] ?? 'bg-gray-100 text-gray-800';
                    $priority = '<span class="px-2 py-1 text-xs rounded-full ' . $priorityClass . '">' . ucfirst($request['priority']) . '</span>';
                    
                    $statusActions = '';
                    if ($request['status'] === 'pending') {
                        $statusActions = '<button onclick="assignRequest(' . $request['id'] . ')" class="text-blue-600 hover:text-blue-900 mr-2" title="Assign">
                            <i class="bi bi-person-plus"></i>
                        </button>';
                    } elseif ($request['status'] === 'in_progress') {
                        $statusActions = '<button onclick="completeRequest(' . $request['id'] . ')" class="text-green-600 hover:text-green-900 mr-2" title="Complete">
                            <i class="bi bi-check-circle"></i>
                        </button>';
                    }
                    
                    $rows[] = [
                        'id' => $request['id'],
                        'data' => [
                            htmlspecialchars($request['title']),
                            htmlspecialchars($request['category']),
                            $priority,
                            htmlspecialchars($request['location']),
                            htmlspecialchars($request['requested_by']),
                            $request['assigned_to'] ? htmlspecialchars($request['assigned_to']) : '-',
                            UIComponents::getStatusBadge($request['status']),
                            date('M d, Y', strtotime($request['created_at'])),
                            '<div class="flex items-center">' . $statusActions . '
                                <button onclick="editRequest(' . $request['id'] . ')" class="text-blue-600 hover:text-blue-900 mr-2" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button onclick="deleteRequest(' . $request['id'] . ')" class="text-red-600 hover:text-red-900" title="Delete">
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

        <!-- Maintenance Request Modal -->
    <div id="requestModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-5 mx-auto p-5 border w-11/12 max-w-3xl shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900 mb-4" id="requestModalTitle">New Maintenance Request</h3>
                    <form method="POST" id="requestForm">
                        <input type="hidden" name="action" id="requestAction" value="create_request">
                        <input type="hidden" name="request_id" id="requestId">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Title</label>
                                <input type="text" name="title" id="requestTitle" required 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Category</label>
                                <select name="category" id="requestCategory" required 
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select Category</option>
                                    <option value="Electrical">Electrical</option>
                                    <option value="Plumbing">Plumbing</option>
                                    <option value="HVAC">HVAC</option>
                                    <option value="Equipment">Equipment</option>
                                    <option value="Building">Building</option>
                                    <option value="IT/Technology">IT/Technology</option>
                                    <option value="Safety">Safety</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Priority</label>
                                <select name="priority" id="requestPriority" required 
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Location</label>
                                <input type="text" name="location" id="requestLocation" required 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Requested By</label>
                                <input type="text" name="requested_by" id="requestRequestedBy" required 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Equipment ID (Optional)</label>
                                <input type="text" name="equipment_id" id="requestEquipmentId" 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Estimated Cost (Optional)</label>
                                <input type="number" name="estimated_cost" id="requestEstimatedCost" step="0.01" min="0" 
                                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Description</label>
                                <textarea name="description" id="requestDescription" rows="4" required 
                                          class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-2 mt-6">
                            <button type="button" onclick="closeRequestModal()" 
                                    class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                                Cancel
                            </button>
                            <button type="submit" 
                                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                Save Request
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Assignment Modal -->
    <div id="assignModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-md shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Assign Request</h3>
                    <form method="POST" id="assignForm">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="request_id" id="assignRequestId">
                        <input type="hidden" name="new_status" value="in_progress">
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Assign To</label>
                                <select name="assigned_to" required 
                                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select Employee</option>
                                    <?php foreach ($employees as $employee): ?>
                                        <option value="<?= htmlspecialchars($employee['name']) ?>">
                                            <?= htmlspecialchars($employee['name']) ?> (<?= htmlspecialchars($employee['department']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-2 mt-6">
                            <button type="button" onclick="closeAssignModal()" 
                                    class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                                Cancel
                            </button>
                            <button type="submit" 
                                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                Assign
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    const requests = <?= json_encode($requests) ?>;

    function openRequestModal() {
        document.getElementById('requestForm').reset();
        document.getElementById('requestAction').value = 'create_request';
        document.getElementById('requestModalTitle').textContent = 'New Maintenance Request';
        document.getElementById('requestModal').classList.remove('hidden');
    }

    function editRequest(requestId) {
        const request = requests.find(r => r.id == requestId);
        if (request) {
            document.getElementById('requestAction').value = 'update_request';
            document.getElementById('requestId').value = request.id;
            document.getElementById('requestModalTitle').textContent = 'Edit Maintenance Request';
            document.getElementById('requestTitle').value = request.title;
            document.getElementById('requestCategory').value = request.category;
            document.getElementById('requestPriority').value = request.priority;
            document.getElementById('requestLocation').value = request.location;
            document.getElementById('requestRequestedBy').value = request.requested_by;
            document.getElementById('requestEquipmentId').value = request.equipment_id || '';
            document.getElementById('requestEstimatedCost').value = request.estimated_cost || '';
            document.getElementById('requestDescription').value = request.description;
            document.getElementById('requestModal').classList.remove('hidden');
        }
    }

    function assignRequest(requestId) {
        document.getElementById('assignRequestId').value = requestId;
        document.getElementById('assignModal').classList.remove('hidden');
    }

    function completeRequest(requestId) {
        if (confirm('Mark this request as completed?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="request_id" value="${requestId}">
                <input type="hidden" name="new_status" value="completed">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function deleteRequest(requestId) {
        const request = requests.find(r => r.id == requestId);
        if (request && confirm(`Are you sure you want to delete "${request.title}"?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_request">
                <input type="hidden" name="request_id" value="${requestId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function closeRequestModal() {
        document.getElementById('requestModal').classList.add('hidden');
    }

    function closeAssignModal() {
        document.getElementById('assignModal').classList.add('hidden');
    }
    </script>
</body>
</html>
