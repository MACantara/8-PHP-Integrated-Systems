<?php
require_once '../shared/classes/DataExchangeService.php';
require_once 'models/Event.php';

$dataExchange = new DataExchangeService();
$eventModel = new Event();

$eventId = (int)$_GET['event_id'];
$event = $eventModel->findById($eventId);
$attendees = $dataExchange->getEventAttendees($eventId);

if (!$event) {
    echo '<p class="text-red-600">Event not found.</p>';
    exit;
}
?>

<div class="space-y-4">
    <div class="text-center">
        <h4 class="text-xl font-semibold text-gray-800"><?= htmlspecialchars($event['title']) ?></h4>
        <p class="text-gray-600">
            <?= date('M d, Y', strtotime($event['event_date'])) ?> at <?= htmlspecialchars($event['venue']) ?>
        </p>
        <p class="text-sm text-gray-500">
            <?= date('H:i', strtotime($event['start_time'])) ?> - <?= date('H:i', strtotime($event['end_time'])) ?>
        </p>
    </div>
    
    <div class="border-t pt-4">
        <h5 class="text-lg font-medium text-gray-800 mb-3 flex items-center">
            <i class="bi bi-people mr-2"></i>Registered Attendees 
            <span class="ml-2 bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                <?= count($attendees) ?>
            </span>
        </h5>
        
        <?php if (empty($attendees)): ?>
            <p class="text-gray-500 italic text-center py-6">No attendees registered yet.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($attendees as $attendee): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center text-white font-medium">
                                <?= strtoupper(substr($attendee['first_name'], 0, 1) . substr($attendee['last_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <h6 class="font-medium text-gray-800">
                                    <?= htmlspecialchars($attendee['first_name'] . ' ' . $attendee['last_name']) ?>
                                </h6>
                                <p class="text-sm text-gray-600"><?= htmlspecialchars($attendee['email']) ?></p>
                                <?php if ($attendee['company']): ?>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars($attendee['company']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-gray-500">
                                Registered: <?= date('M d, Y', strtotime($attendee['registered_at'])) ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="border-t pt-4 text-center text-sm text-gray-600">
        <p>
            <strong>Capacity:</strong> <?= count($attendees) ?> / <?= $event['max_attendees'] ?> attendees
            <?php if (count($attendees) >= $event['max_attendees']): ?>
                <span class="ml-2 text-red-600 font-medium">(Full)</span>
            <?php endif; ?>
        </p>
    </div>
</div>