<?php
require_once '../shared/classes/DataExchangeService.php';

$dataExchange = new DataExchangeService();
$eventId = (int)$_GET['event_id'];

header('Content-Type: application/json');
echo json_encode($dataExchange->getEventAttendeeIds($eventId));
?>