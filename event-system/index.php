<?php
require_once '../shared/components/UIComponents.php';
require_once '../shared/classes/DataExchangeService.php';
require_once 'models/Event.php';

$eventModel = new Event();
$dataExchange = new DataExchangeService();

// Get data for integration
$customers = $dataExchange->getCustomers('active');
$employees = $dataExchange->getEmployees();
$transactions = [];

// Handle form submissions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $data = [
                    'title' => $_POST['title'],
                    'description' => $_POST['description'],
                    'event_date' => $_POST['event_date'],
                    'start_time' => $_POST['start_time'],
                    'end_time' => $_POST['end_time'],
                    'venue' => $_POST['venue'],
                    'max_attendees' => (int)$_POST['max_attendees'],
                    'current_attendees' => 0,
                    'status' => $_POST['status'],
                    'coordinator_id' => $_POST['coordinator_id'] ? (int)$_POST['coordinator_id'] : null,
                    'event_cost' => (float)($_POST['event_cost'] ?? 0)
                ];
                
                if ($eventModel->create($data)) {
                    $eventId = $eventModel->getLastInsertId();
                    
                    // Add selected attendees
                    if (!empty($_POST['attendees'])) {
                        foreach ($_POST['attendees'] as $customerId) {
                            $dataExchange->addEventAttendee($eventId, (int)$customerId);
                        }
                    }
                    
                    // Auto-create financial transaction if cost > 0
                    if ($data['event_cost'] > 0) {
                        $transactionData = [
                            'type' => 'expense',
                            'category' => 'event_expense',
                            'amount' => $data['event_cost'],
                            'description' => "Event expense: {$data['title']} - {$data['venue']}",
                            'reference_system' => 'event',
                            'reference_id' => $eventId,
                            'transaction_date' => date('Y-m-d H:i:s')
                        ];
                        $dataExchange->autoCreateTransaction($transactionData);
                    }
                    
                    $message = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Event created successfully!</div>';
                }
                break;
                
            case 'update':
                $eventId = $_POST['event_id'];
                $data = [
                    'title' => $_POST['title'],
                    'description' => $_POST['description'],
                    'event_date' => $_POST['event_date'],
                    'start_time' => $_POST['start_time'],
                    'end_time' => $_POST['end_time'],
                    'venue' => $_POST['venue'],
                    'max_attendees' => (int)$_POST['max_attendees'],
                    'status' => $_POST['status']
                ];
                
                if ($eventModel->update($eventId, $data)) {
                    $message = '<div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded mb-4">Event updated successfully!</div>';
                }
                break;
                
            case 'delete':
                if ($eventModel->delete($_POST['event_id'])) {
                    $message = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">Event deleted successfully!</div>';
                }
                break;
        }
    }
}

$events = $eventModel->findAll();

echo UIComponents::getHeader('Event Management System', 'event-system');
?>

<div class="container mx-auto p-6">
    <?= $message ?>
    
    <div class="mb-8">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="text-3xl font-bold text-gray-800">
                    <i class="bi bi-calendar-event mr-3"></i>Event Management
                </h2>
                <p class="text-gray-600 mt-2">Plan and manage events</p>
            </div>
            <div class="space-x-2">
                <button onclick="openAddModal()" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <i class="bi bi-plus-lg mr-2"></i>Add New Event
                </button>
                <?= UIComponents::getButton('Calendar View', '#', 'secondary', 'calendar') ?>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-calendar-check text-blue-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Total Events</p>
                    <p class="text-2xl font-bold text-gray-800"><?= count($events) ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-play-circle text-green-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Active Events</p>
                    <p class="text-2xl font-bold text-gray-800">
                        <?= count(array_filter($events, fn($e) => $e['status'] === 'active')) ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-clock text-yellow-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Planned Events</p>
                    <p class="text-2xl font-bold text-gray-800">
                        <?= count(array_filter($events, fn($e) => $e['status'] === 'planned')) ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-check-circle text-purple-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Completed</p>
                    <p class="text-2xl font-bold text-gray-800">
                        <?= count(array_filter($events, fn($e) => $e['status'] === 'completed')) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Event List -->
    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Event List</h3>
        </div>
        
        <div class="p-6">
            <?php
            $headers = ['Title', 'Date', 'Time', 'Venue', 'Attendees', 'Coordinator', 'Status', 'Actions'];
            $rows = [];
            
            foreach ($events as $event) {
                // Get coordinator name
                $coordinatorName = 'Not assigned';
                if ($event['coordinator_id']) {
                    $coordinator = array_filter($employees, fn($emp) => $emp['id'] == $event['coordinator_id']);
                    if (!empty($coordinator)) {
                        $coordinatorName = reset($coordinator)['name'];
                    }
                }
                
                $rows[] = [
                    'id' => $event['id'],
                    'data' => [
                        htmlspecialchars($event['title']),
                        date('M d, Y', strtotime($event['event_date'])),
                        date('H:i', strtotime($event['start_time'])) . ' - ' . date('H:i', strtotime($event['end_time'])),
                        htmlspecialchars($event['venue']),
                        $event['current_attendees'] . '/' . $event['max_attendees'],
                        htmlspecialchars($coordinatorName),
                        UIComponents::getStatusBadge($event['status']),
                        '<div class="flex space-x-2">
                            <button onclick="viewAttendees(' . $event['id'] . ')" class="text-green-600 hover:text-green-900" title="View Attendees">
                                <i class="bi bi-people"></i>
                            </button>
                            <button onclick="editEvent(' . $event['id'] . ')" class="text-blue-600 hover:text-blue-900" title="Edit Event">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button onclick="deleteEvent(' . $event['id'] . ')" class="text-red-600 hover:text-red-900" title="Delete Event">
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

    <!-- Add Event Modal -->
    <div id="eventModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50"> 
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-2xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 id="modalTitle" class="text-lg font-medium text-gray-900 mb-4">Add New Event</h3>
                <form method="POST" id="eventForm">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="event_id" id="eventId">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Event Title</label>
                            <input type="text" name="title" id="title" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Description</label>
                            <textarea name="description" id="description" rows="3" 
                                      class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Event Date</label>
                            <input type="date" name="event_date" id="event_date" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Venue</label>
                            <input type="text" name="venue" id="venue" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Start Time</label>
                            <input type="time" name="start_time" id="start_time" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">End Time</label>
                            <input type="time" name="end_time" id="end_time" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Max Attendees</label>
                            <input type="number" name="max_attendees" id="max_attendees" min="1" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Event Cost ($)</label>
                            <input type="number" name="event_cost" id="event_cost" min="0" step="0.01" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   placeholder="0.00">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Event Coordinator</label>
                            <select name="coordinator_id" id="coordinator_id" 
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Select coordinator...</option>
                                <?php foreach ($employees as $employee): ?>
                                    <option value="<?= $employee['id'] ?>">
                                        <?= htmlspecialchars($employee['name']) ?> (<?= htmlspecialchars($employee['department']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Status</label>
                            <select name="status" id="status" 
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="planned">Planned</option>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Select Attendees (from CRM)</label>
                            <div class="max-h-32 overflow-y-auto border border-gray-300 rounded-md p-2 bg-gray-50">
                                <?php foreach ($customers as $customer): ?>
                                    <label class="flex items-center space-x-2 py-1">
                                        <input type="checkbox" name="attendees[]" value="<?= $customer['id'] ?>" 
                                               class="text-blue-600 focus:ring-blue-500">
                                        <span class="text-sm">
                                            <?= htmlspecialchars($customer['name']) ?> 
                                            <span class="text-gray-500">(<?= htmlspecialchars($customer['email']) ?>)</span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-2 mt-6">
                        <button type="button" onclick="closeModal()" 
                                class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            Save Event
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- View Attendees Modal -->
    <div id="attendeesModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-2xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Event Attendees</h3>
                <div id="attendeesContent">
                    <!-- Content will be loaded via AJAX -->
                </div>
                <div class="flex justify-end mt-6">
                    <button type="button" onclick="closeAttendeesModal()" 
                            class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const eventData = <?= json_encode($events) ?>;

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New Event';
    document.getElementById('formAction').value = 'create';
    document.getElementById('eventForm').reset();
    // Clear all checkboxes
    const checkboxes = document.querySelectorAll('input[name="attendees[]"]');
    checkboxes.forEach(cb => cb.checked = false);
    document.getElementById('eventModal').classList.remove('hidden');
}

function editEvent(id) {
    const event = eventData.find(e => e.id == id);
    if (event) {
        document.getElementById('modalTitle').textContent = 'Edit Event';
        document.getElementById('formAction').value = 'update';
        document.getElementById('eventId').value = event.id;
        document.getElementById('title').value = event.title;
        document.getElementById('description').value = event.description;
        document.getElementById('event_date').value = event.event_date;
        document.getElementById('start_time').value = event.start_time;
        document.getElementById('end_time').value = event.end_time;
        document.getElementById('venue').value = event.venue;
        document.getElementById('max_attendees').value = event.max_attendees;
        document.getElementById('event_cost').value = event.event_cost || '';
        document.getElementById('coordinator_id').value = event.coordinator_id || '';
        document.getElementById('status').value = event.status;
        
        // Load attendees for this event
        loadEventAttendees(event.id);
        
        document.getElementById('eventModal').classList.remove('hidden');
    }
}

function loadEventAttendees(eventId) {
    fetch('get_event_attendees.php?event_id=' + eventId)
        .then(response => response.json())
        .then(attendeeIds => {
            const checkboxes = document.querySelectorAll('input[name="attendees[]"]');
            checkboxes.forEach(cb => {
                cb.checked = attendeeIds.includes(parseInt(cb.value));
            });
        })
        .catch(error => console.error('Error loading attendees:', error));
}

function viewAttendees(eventId) {
    fetch('get_event_attendees_list.php?event_id=' + eventId)
        .then(response => response.text())
        .then(data => {
            document.getElementById('attendeesContent').innerHTML = data;
            document.getElementById('attendeesModal').classList.remove('hidden');
        })
        .catch(error => {
            console.error('Error loading attendees:', error);
            document.getElementById('attendeesContent').innerHTML = '<p class="text-red-600">Error loading attendees.</p>';
            document.getElementById('attendeesModal').classList.remove('hidden');
        });
}

function deleteEvent(id) {
    const event = eventData.find(e => e.id == id);
    if (event && confirm(`Are you sure you want to delete "${event.title}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="event_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function closeModal() {
    document.getElementById('eventModal').classList.add('hidden');
}

function closeAttendeesModal() {
    document.getElementById('attendeesModal').classList.add('hidden');
}
</script>
        document.getElementById('title').value = event.title;
        document.getElementById('description').value = event.description;
        document.getElementById('event_date').value = event.event_date;
        document.getElementById('start_time').value = event.start_time;
        document.getElementById('end_time').value = event.end_time;
        document.getElementById('venue').value = event.venue;
        document.getElementById('max_attendees').value = event.max_attendees;
        document.getElementById('status').value = event.status;
        document.getElementById('eventModal').classList.remove('hidden');
    }
}

function deleteEvent(id) {
    if (confirm('Are you sure you want to delete this event?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="event_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function closeModal() {
    document.getElementById('eventModal').classList.add('hidden');
}
</script>

<?php echo UIComponents::getFooter(); ?>
