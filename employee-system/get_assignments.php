<?php
require_once '../shared/classes/DataExchangeService.php';
require_once 'models/Employee.php';

$dataExchange = new DataExchangeService();
$employeeModel = new Employee();

$employeeId = (int)$_GET['employee_id'];
$employee = $employeeModel->findById($employeeId);
$assignments = $dataExchange->getEmployeeAssignments($employeeId);

if (!$employee) {
    echo '<p class="text-red-600">Employee not found.</p>';
    exit;
}
?>

<div class="space-y-6">
    <div class="text-center">
        <h4 class="text-xl font-semibold text-gray-800">
            <?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?>
        </h4>
        <p class="text-gray-600"><?= htmlspecialchars($employee['position']) ?> - <?= htmlspecialchars($employee['department']) ?></p>
    </div>
    
    <!-- Customer Assignments -->
    <div>
        <h5 class="text-lg font-medium text-gray-800 mb-3 flex items-center">
            <i class="bi bi-person-plus mr-2"></i>Customer Assignments 
            <span class="ml-2 bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                <?= count($assignments['customers']) ?>
            </span>
        </h5>
        
        <?php if (empty($assignments['customers'])): ?>
            <p class="text-gray-500 italic">No customer assignments found.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($assignments['customers'] as $assignment): ?>
                    <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                        <div class="flex justify-between items-start">
                            <div>
                                <h6 class="font-medium text-gray-800">
                                    <?= htmlspecialchars($assignment['first_name'] . ' ' . $assignment['last_name']) ?>
                                </h6>
                                <p class="text-sm text-gray-600"><?= htmlspecialchars($assignment['email']) ?></p>
                                <?php if ($assignment['company']): ?>
                                    <p class="text-sm text-gray-600"><?= htmlspecialchars($assignment['company']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    <?= ucwords(str_replace('_', ' ', $assignment['assignment_type'])) ?>
                                </span>
                                <p class="text-xs text-gray-500 mt-1">
                                    Assigned: <?= date('M d, Y', strtotime($assignment['assigned_date'])) ?>
                                </p>
                            </div>
                        </div>
                        <?php if ($assignment['notes']): ?>
                            <p class="text-sm text-gray-700 mt-2 bg-white p-2 rounded border">
                                <?= htmlspecialchars($assignment['notes']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Maintenance Assignments -->
    <div>
        <h5 class="text-lg font-medium text-gray-800 mb-3 flex items-center">
            <i class="bi bi-tools mr-2"></i>Maintenance Assignments 
            <span class="ml-2 bg-orange-100 text-orange-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                <?= count($assignments['maintenance']) ?>
            </span>
        </h5>
        
        <?php if (empty($assignments['maintenance'])): ?>
            <p class="text-gray-500 italic">No maintenance assignments found.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($assignments['maintenance'] as $assignment): ?>
                    <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                        <div class="flex justify-between items-start">
                            <div>
                                <h6 class="font-medium text-gray-800">
                                    #<?= $assignment['maintenance_id'] ?> - <?= htmlspecialchars($assignment['title']) ?>
                                </h6>
                                <p class="text-sm text-gray-600"><?= htmlspecialchars($assignment['description']) ?></p>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                                    <?= ucwords(str_replace('_', ' ', $assignment['role'])) ?>
                                </span>
                                <p class="text-xs text-gray-500 mt-1">
                                    Assigned: <?= date('M d, Y', strtotime($assignment['assigned_date'])) ?>
                                </p>
                            </div>
                        </div>
                        <div class="flex space-x-4 mt-2">
                            <span class="text-xs text-gray-600">
                                Priority: <span class="font-medium"><?= ucfirst($assignment['priority']) ?></span>
                            </span>
                            <span class="text-xs text-gray-600">
                                Status: <span class="font-medium"><?= ucfirst($assignment['status']) ?></span>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>