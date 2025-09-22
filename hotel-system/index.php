<?php
require_once '../shared/components/UIComponents.php';
require_once 'models/HotelModel.php';
require_once '../shared/classes/DataExchangeService.php';

$roomModel = new Room();
$reservationModel = new Reservation();
$dataExchange = new DataExchangeService();

// Handle form submissions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_reservation':
                $roomId = $_POST['room_id'];
                $checkIn = $_POST['check_in_date'];
                $checkOut = $_POST['check_out_date'];
                
                // Check room availability
                if ($dataExchange->checkRoomAvailability($roomId, $checkIn, $checkOut)) {
                    $room = $roomModel->findById($roomId);
                    $nights = (strtotime($checkOut) - strtotime($checkIn)) / (60 * 60 * 24);
                    $totalAmount = $room['price_per_night'] * $nights;
                    
                    $data = [
                        'room_id' => $roomId,
                        'guest_name' => $_POST['guest_name'],
                        'guest_email' => $_POST['guest_email'],
                        'guest_phone' => $_POST['guest_phone'],
                        'check_in_date' => $checkIn,
                        'check_out_date' => $checkOut,
                        'guests_count' => (int)$_POST['guests_count'],
                        'total_amount' => $totalAmount,
                        'status' => 'confirmed'
                    ];
                    
                    if ($reservationModel->create($data)) {
                        $reservationId = $reservationModel->getLastInsertId();
                        
                        // Auto-create financial transaction for the reservation
                        $transactionData = [
                            'type' => 'income',
                            'category' => 'hotel_revenue',
                            'amount' => $totalAmount,
                            'description' => "Hotel reservation: {$_POST['guest_name']} - Room {$room['room_number']} ({$checkIn} to {$checkOut})",
                            'reference_system' => 'hotel',
                            'reference_id' => $reservationId,
                            'transaction_date' => date('Y-m-d H:i:s')
                        ];
                        $dataExchange->autoCreateTransaction($transactionData);
                        
                        $message = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Reservation created successfully! Financial transaction auto-generated.</div>';
                    }
                } else {
                    $message = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">Room is not available for selected dates!</div>';
                }
                break;
                
            case 'update_reservation':
                $reservationId = $_POST['reservation_id'];
                $data = [
                    'guest_name' => $_POST['guest_name'],
                    'guest_email' => $_POST['guest_email'],
                    'guest_phone' => $_POST['guest_phone'],
                    'guests_count' => (int)$_POST['guests_count'],
                    'status' => $_POST['status']
                ];
                
                if ($reservationModel->update($reservationId, $data)) {
                    $message = '<div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded mb-4">Reservation updated successfully!</div>';
                }
                break;
        }
    }
}

$rooms = $roomModel->findAll();
$reservations = $reservationModel->getReservationsWithRooms();
$customers = $dataExchange->getCustomers('active'); // Get active customers for quick selection

echo UIComponents::getHeader('Hotel Reservation System', 'hotel-system');
?>

<div class="container mx-auto p-6">
    <?= $message ?>
    
    <div class="mb-8">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="text-3xl font-bold text-gray-800">
                    <i class="bi bi-building mr-3"></i>Hotel Reservation System
                </h2>
                <p class="text-gray-600 mt-2">Manage room bookings and availability</p>
            </div>
            <div class="space-x-2">
                <button onclick="openReservationModal()" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <i class="bi bi-plus-lg mr-2"></i>New Reservation
                </button>
                <?= UIComponents::getButton('Room Management', '#', 'secondary', 'door-open') ?>
            </div>
        </div>
    </div>

    <!-- Hotel Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-door-open text-blue-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Total Rooms</p>
                    <p class="text-2xl font-bold text-gray-800"><?= count($rooms) ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-check-circle text-green-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Available Rooms</p>
                    <p class="text-2xl font-bold text-gray-800">
                        <?= count(array_filter($rooms, fn($r) => $r['status'] === 'available')) ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-calendar-check text-purple-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Total Reservations</p>
                    <p class="text-2xl font-bold text-gray-800"><?= count($reservations) ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <i class="bi bi-currency-dollar text-green-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-gray-600">Occupancy Rate</p>
                    <p class="text-2xl font-bold text-gray-800">
                        <?= round((count($rooms) - count(array_filter($rooms, fn($r) => $r['status'] === 'available'))) / count($rooms) * 100) ?>%
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Cross-System Integration Panel -->
    <div class="bg-white rounded-lg shadow-md mb-6">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">
                <i class="bi bi-diagram-3 mr-2"></i>System Integration Dashboard
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                
                <!-- CRM Integration -->
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-medium text-gray-800">CRM Integration</h4>
                        <i class="bi bi-people text-blue-600"></i>
                    </div>
                    <p class="text-sm text-gray-600 mb-2"><?= count($customers) ?> customers available</p>
                    <p class="text-xs text-green-600">✓ Quick customer selection enabled</p>
                    <p class="text-xs text-green-600">✓ Auto-populate guest details</p>
                </div>
                
                <!-- Financial Integration -->
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-medium text-gray-800">Financial Integration</h4>
                        <i class="bi bi-graph-up text-green-600"></i>
                    </div>
                    <?php 
                    $totalRevenue = array_sum(array_column($reservations, 'total_amount'));
                    ?>
                    <p class="text-sm text-gray-600 mb-2">Revenue: $<?= number_format($totalRevenue, 2) ?></p>
                    <p class="text-xs text-green-600">✓ Auto-create transactions</p>
                    <p class="text-xs text-green-600">✓ Real-time revenue tracking</p>
                </div>
                
                <!-- Availability Status -->
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-medium text-gray-800">Room Status</h4>
                        <i class="bi bi-calendar-check text-purple-600"></i>
                    </div>
                    <?php 
                    $upcomingCheckIns = count(array_filter($reservations, fn($r) => 
                        $r['status'] === 'confirmed' && $r['check_in_date'] >= date('Y-m-d')
                    ));
                    ?>
                    <p class="text-sm text-gray-600 mb-2"><?= $upcomingCheckIns ?> upcoming check-ins</p>
                    <p class="text-xs text-blue-600">✓ Real-time availability</p>
                    <p class="text-xs text-blue-600">✓ Automatic calculations</p>
                </div>
                
            </div>
        </div>
    </div>

    <!-- Recent Reservations -->
    <div class="bg-white rounded-lg shadow-md">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Recent Reservations</h3>
        </div>
        
        <div class="p-6">
            <?php
            $headers = ['Guest Name', 'Room', 'Check-in', 'Check-out', 'Guests', 'Amount', 'Status', 'Actions'];
            $rows = [];
            
            foreach ($reservations as $reservation) {
                $rows[] = [
                    'id' => $reservation['id'],
                    'data' => [
                        htmlspecialchars($reservation['guest_name']),
                        $reservation['room_number'] . ' (' . ucfirst($reservation['room_type']) . ')',
                        date('M d, Y', strtotime($reservation['check_in_date'])),
                        date('M d, Y', strtotime($reservation['check_out_date'])),
                        $reservation['guests_count'],
                        '$' . number_format($reservation['total_amount'], 2),
                        UIComponents::getStatusBadge($reservation['status']),
                        '<div class="flex space-x-2">
                            <button onclick="editReservation(' . $reservation['id'] . ')" class="text-blue-600 hover:text-blue-900">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button onclick="checkInOut(' . $reservation['id'] . ', \'' . $reservation['status'] . '\')" class="text-green-600 hover:text-green-900">
                                <i class="bi bi-door-open"></i>
                            </button>
                        </div>'
                    ]
                ];
            }
            
            echo UIComponents::getTable($headers, $rows, []);
            ?>
        </div>
    </div>

    <!-- New Reservation Modal -->
    <div id="reservationModal" class="hidden fixed inset-0 bg-gray-600/50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-2xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 id="modalTitle" class="text-lg font-medium text-gray-900 mb-4">New Reservation</h3>
                <form method="POST" id="reservationForm">
                    <input type="hidden" name="action" id="formAction" value="create_reservation">
                    <input type="hidden" name="reservation_id" id="reservationId">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Guest Information</label>
                            <div class="bg-gray-50 p-4 rounded-md">
                                <div class="flex items-center space-x-4 mb-3">
                                    <label class="flex items-center">
                                        <input type="radio" name="guest_type" value="existing" onchange="toggleGuestInput()" 
                                               class="mr-2 text-blue-600 focus:ring-blue-500">
                                        <span class="text-sm font-medium">Select Existing Customer</span>
                                    </label>
                                    <label class="flex items-center">
                                        <input type="radio" name="guest_type" value="new" onchange="toggleGuestInput()" checked 
                                               class="mr-2 text-blue-600 focus:ring-blue-500">
                                        <span class="text-sm font-medium">New Guest</span>
                                    </label>
                                </div>
                                
                                <!-- Existing Customer Selection -->
                                <div id="existingCustomerDiv" class="hidden">
                                    <select id="customer_select" onchange="selectCustomer(this)" 
                                            class="block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <option value="">Choose existing customer...</option>
                                        <?php foreach ($customers as $customer): ?>
                                            <option value="<?= $customer['id'] ?>" 
                                                    data-name="<?= htmlspecialchars($customer['name']) ?>"
                                                    data-email="<?= htmlspecialchars($customer['email']) ?>" 
                                                    data-phone="<?= htmlspecialchars($customer['phone'] ?? '') ?>">
                                                <?= htmlspecialchars($customer['name']) ?> 
                                                <?php if ($customer['company']): ?>
                                                    - <?= htmlspecialchars($customer['company']) ?>
                                                <?php endif; ?>
                                                (<?= htmlspecialchars($customer['email']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <!-- Manual Guest Input -->
                                <div id="newGuestDiv">
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Guest Name</label>
                                            <input type="text" name="guest_name" id="guest_name" required 
                                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Email</label>
                                            <input type="email" name="guest_email" id="guest_email" 
                                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Phone</label>
                                            <input type="text" name="guest_phone" id="guest_phone" 
                                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Room</label>
                            <select name="room_id" id="room_id" required onchange="updateRoomInfo()"
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Select Room...</option>
                                <?php foreach ($rooms as $room): ?>
                                    <?php if ($room['status'] === 'available'): ?>
                                        <option value="<?= $room['id'] ?>" 
                                                data-price="<?= $room['price_per_night'] ?>"
                                                data-capacity="<?= $room['capacity'] ?>">
                                            Room <?= $room['room_number'] ?> - <?= ucfirst($room['room_type']) ?> ($<?= number_format($room['price_per_night'], 2) ?>/night)
                                        </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Check-in Date</label>
                            <input type="date" name="check_in_date" id="check_in_date" required onchange="calculateTotal()"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Check-out Date</label>
                            <input type="date" name="check_out_date" id="check_out_date" required onchange="calculateTotal()"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Number of Guests</label>
                            <input type="number" name="guests_count" id="guests_count" min="1" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Status</label>
                            <select name="status" id="status" 
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="confirmed">Confirmed</option>
                                <option value="checked_in">Checked In</option>
                                <option value="checked_out">Checked Out</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    
                    <div id="totalAmount" class="mt-4 p-3 bg-gray-50 rounded-md text-lg font-semibold"></div>
                    
                    <div class="flex justify-end space-x-2 mt-6">
                        <button type="button" onclick="closeModal()" 
                                class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            Save Reservation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const reservationData = <?= json_encode($reservations) ?>;

function openReservationModal() {
    document.getElementById('modalTitle').textContent = 'New Reservation';
    document.getElementById('formAction').value = 'create_reservation';
    document.getElementById('reservationForm').reset();
    document.getElementById('check_in_date').value = new Date().toISOString().split('T')[0];
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    document.getElementById('check_out_date').value = tomorrow.toISOString().split('T')[0];
    document.getElementById('reservationModal').classList.remove('hidden');
}

function editReservation(id) {
    const reservation = reservationData.find(r => r.id == id);
    if (reservation) {
        document.getElementById('modalTitle').textContent = 'Edit Reservation';
        document.getElementById('formAction').value = 'update_reservation';
        document.getElementById('reservationId').value = reservation.id;
        document.getElementById('guest_name').value = reservation.guest_name;
        document.getElementById('guest_email').value = reservation.guest_email;
        document.getElementById('guest_phone').value = reservation.guest_phone;
        document.getElementById('guests_count').value = reservation.guests_count;
        document.getElementById('status').value = reservation.status;
        document.getElementById('reservationModal').classList.remove('hidden');
    }
}

function selectCustomer(select) {
    if (select.value) {
        const option = select.selectedOptions[0];
        document.getElementById('guest_name').value = option.dataset.name;
        document.getElementById('guest_email').value = option.dataset.email;
        document.getElementById('guest_phone').value = option.dataset.phone;
    }
}

function toggleGuestInput() {
    const existingRadio = document.querySelector('input[name="guest_type"][value="existing"]');
    const newRadio = document.querySelector('input[name="guest_type"][value="new"]');
    const existingDiv = document.getElementById('existingCustomerDiv');
    const newDiv = document.getElementById('newGuestDiv');
    
    if (existingRadio.checked) {
        existingDiv.classList.remove('hidden');
        newDiv.classList.add('hidden');
        // Clear manual inputs
        document.getElementById('guest_name').value = '';
        document.getElementById('guest_email').value = '';
        document.getElementById('guest_phone').value = '';
        // Make customer select required
        document.getElementById('customer_select').required = true;
        document.getElementById('guest_name').required = false;
    } else {
        existingDiv.classList.add('hidden');
        newDiv.classList.remove('hidden');
        // Clear customer selection
        document.getElementById('customer_select').value = '';
        document.getElementById('customer_select').required = false;
        document.getElementById('guest_name').required = true;
    }
}

function updateRoomInfo() {
    const select = document.getElementById('room_id');
    const guestCountInput = document.getElementById('guests_count');
    
    if (select.value) {
        const option = select.selectedOptions[0];
        const capacity = option.dataset.capacity;
        guestCountInput.max = capacity;
        guestCountInput.value = Math.min(guestCountInput.value || 1, capacity);
        calculateTotal();
    }
}

function calculateTotal() {
    const roomSelect = document.getElementById('room_id');
    const checkIn = document.getElementById('check_in_date').value;
    const checkOut = document.getElementById('check_out_date').value;
    const totalDiv = document.getElementById('totalAmount');
    
    if (roomSelect.value && checkIn && checkOut) {
        const option = roomSelect.selectedOptions[0];
        const pricePerNight = parseFloat(option.dataset.price);
        const nights = (new Date(checkOut) - new Date(checkIn)) / (1000 * 60 * 60 * 24);
        
        if (nights > 0) {
            const total = pricePerNight * nights;
            totalDiv.innerHTML = `Total Amount: $${total.toFixed(2)} (${nights} night${nights > 1 ? 's' : ''} × $${pricePerNight.toFixed(2)})`;
        } else {
            totalDiv.innerHTML = 'Please select valid dates';
        }
    } else {
        totalDiv.innerHTML = '';
    }
}

function checkInOut(id, currentStatus) {
    let newStatus = currentStatus;
    let action = '';
    
    if (currentStatus === 'confirmed') {
        newStatus = 'checked_in';
        action = 'Check In';
    } else if (currentStatus === 'checked_in') {
        newStatus = 'checked_out';
        action = 'Check Out';
    } else {
        return;
    }
    
    if (confirm(`Are you sure you want to ${action.toLowerCase()} this guest?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        const reservation = reservationData.find(r => r.id == id);
        form.innerHTML = `
            <input type="hidden" name="action" value="update_reservation">
            <input type="hidden" name="reservation_id" value="${id}">
            <input type="hidden" name="guest_name" value="${reservation.guest_name}">
            <input type="hidden" name="guest_email" value="${reservation.guest_email}">
            <input type="hidden" name="guest_phone" value="${reservation.guest_phone}">
            <input type="hidden" name="guests_count" value="${reservation.guests_count}">
            <input type="hidden" name="status" value="${newStatus}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function closeModal() {
    document.getElementById('reservationModal').classList.add('hidden');
}
</script>

<?php echo UIComponents::getFooter(); ?>
