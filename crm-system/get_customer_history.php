<?php
require_once '../shared/classes/DataExchangeService.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'Customer ID required']);
    exit;
}

$customerId = (int)$_GET['id'];
$dataExchange = new DataExchangeService();

try {
    $history = $dataExchange->getCustomerHistory($customerId);
    echo json_encode($history);
} catch (Exception $e) {
    echo json_encode(['error' => 'Failed to load customer history']);
}
?>