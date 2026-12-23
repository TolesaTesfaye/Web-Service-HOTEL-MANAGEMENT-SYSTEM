<?php
/**
 * LUXESTAY Manager Rooms Management
 * Premium room management interface for hotel managers
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('manager');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Page configuration
$pageTitle = 'Room Management';
$pageDescription = 'Manage rooms in your hotel';
$customCSS = ['../assets/css/manager-dashboard.css', '../assets/css/manager-rooms.css'];

// Get flash message
$flash = getFlashMessage();

// Handle hotel selection from query parameter
if (isset($_GET['hotel_id']) && is_numeric($_GET['hotel_id'])) {
    setManagerCurrentHotel($currentUser['user_id'], (int) $_GET['hotel_id']);
}

// Get current hotel (selected or first assigned)
$hotel = getManagerCurrentHotel($currentUser['user_id']);

if (!$hotel) {
    header('Location: dashboard.php');
    exit();
}

// Get all hotels assigned to this manager
$managerHotels = getManagerHotels($currentUser['user_id']);

// Get statistics
$stats = [];

// Total rooms
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM rooms WHERE hotel_id = ?");
$stmt->execute([$hotel['hotel_id']]);
$stats['total_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Available rooms
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM rooms WHERE hotel_id = ? AND status = 'available'");
$stmt->execute([$hotel['hotel_id']]);
$stats['available_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Occupied rooms
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM rooms WHERE hotel_id = ? AND status = 'occupied'");
$stmt->execute([$hotel['hotel_id']]);
$stats['occupied_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Maintenance rooms
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM rooms WHERE hotel_id = ? AND status = 'maintenance'");
$stmt->execute([$hotel['hotel_id']]);
$stats['maintenance_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get all rooms for this hotel
$stmt = $conn->prepare("SELECT r.*, rt.type_name, rt.max_occupancy, r.price_per_night
                        FROM rooms r
                        JOIN room_types rt ON r.room_type_id = rt.room_type_id
                        WHERE r.hotel_id = ?
                        ORDER BY r.room_number");
$stmt->execute([$hotel['hotel_id']]);
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get room types for the hotel
$stmt = $conn->prepare("SELECT DISTINCT rt.* FROM room_types rt
                        JOIN rooms r ON r.room_type_id = rt.room_type_id
                        WHERE r.hotel_id = ?");
$stmt->execute([$hotel['hotel_id']]);
$roomTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Include LUXESTAY layout components
include_once '../components/layout/manager-header.php';
include_once '../components/layout/manager-sidebar.php';
include_once '../components/layout/manager-topbar.php';
include_once '../components/ui/stat-card.php';
?>

<!-- Main Content -->
<main class="main-content manager-rooms" id="main-content">
    
    <!-- Flash Messages -->
    <?php if ($flash && isset($flash['message']) && $flash['message']): ?>
        <div class="alert alert-<?php echo $flash['type']; ?>" style="margin-bottom: var(--space-6);">
            <div class="alert-icon">
                <?php if ($flash['type'] === 'success'): ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                <?php else: ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                <?php endif; ?>
            </div>
            <div>
                <div class="alert-message"><?php echo htmlspecialchars($flash['message']); ?></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1 class="page-title">Room Management</h1>
            <p class="page-subtitle">Manage all rooms in <?php echo htmlspecialchars($hotel['hotel_name']); ?></p>
        </div>
        <div class="page-actions">
            <a href="room-create.php" class="btn btn-primary">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Add New Room
            </a>
        </div>
    </div>

    <!-- Statistics Grid -->
    <div class="stats-grid" style="margin-bottom: var(--space-6);">
        <?php
        renderStatCard([
            'icon' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <path d="M9 22V12h6v10"></path>
                      </svg>',
            'value' => $stats['total_rooms'],
            'label' => 'Total Rooms',
            'sublabel' => 'All rooms',
            'variant' => 'primary'
        ]);
        
        renderStatCard([
            'icon' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                      </svg>',
            'value' => $stats['available_rooms'],
            'label' => 'Available',
            'sublabel' => 'Ready to book',
            'variant' => 'success'
        ]);
        
        renderStatCard([
            'icon' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                      </svg>',
            'value' => $stats['occupied_rooms'],
            'label' => 'Occupied',
            'sublabel' => 'Currently in use',
            'variant' => 'warning'
        ]);
        
        renderStatCard([
            'icon' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        <path d="m9 12 2 2 4-4"></path>
                      </svg>',
            'value' => $stats['maintenance_rooms'],
            'label' => 'Maintenance',
            'sublabel' => 'Under service',
            'variant' => 'info'
        ]);
        ?>
    </div>

    <!-- Filter Tabs -->
    <div class="card" style="margin-bottom: var(--space-4); padding: var(--space-3);">
        <div style="display: flex; gap: var(--space-2); flex-wrap: wrap;">
            <button class="btn btn-secondary" onclick="filterRooms('all')" id="filter-all">
                All Rooms (<?php echo $stats['total_rooms']; ?>)
            </button>
            <button class="btn btn-secondary" onclick="filterRooms('available')" id="filter-available">
                Available (<?php echo $stats['available_rooms']; ?>)
            </button>
            <button class="btn btn-secondary" onclick="filterRooms('occupied')" id="filter-occupied">
                Occupied (<?php echo $stats['occupied_rooms']; ?>)
            </button>
            <button class="btn btn-secondary" onclick="filterRooms('maintenance')" id="filter-maintenance">
                Maintenance (<?php echo $stats['maintenance_rooms']; ?>)
            </button>
        </div>
    </div>

    <!-- Rooms List -->
    <div class="card">
        <div class="card-header" style="margin-bottom: var(--space-5); padding-bottom: var(--space-4); border-bottom: 1px solid var(--border-color);">
            <div>
                <h2 style="font-size: 1.25rem; font-weight: 600; color: var(--text-primary); margin-bottom: var(--space-1);">All Rooms</h2>
                <p style="font-size: 0.875rem; color: var(--text-secondary);">Manage and monitor all rooms in your hotel</p>
            </div>
        </div>
        
        <?php if (count($rooms) > 0): ?>
            <div class="table-responsive">
                <table class="table" id="roomsTable">
                    <thead>
                        <tr>
                            <th>Room Number</th>
                            <th>Type</th>
                            <th>Capacity</th>
                            <th>Price/Night</th>
                            <th>Floor</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rooms as $room): ?>
                            <tr data-status="<?php echo strtolower($room['status']); ?>">
                                <td>
                                    <div style="display: flex; align-items: center; gap: var(--space-2);">
                                        <div style="width: 40px; height: 40px; background: var(--bg-hover); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; font-weight: 700; color: var(--primary-navy);">
                                            <?php echo htmlspecialchars($room['room_number']); ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 600;">Room <?php echo htmlspecialchars($room['room_number']); ?></div>
                                            <div style="font-size: 0.875rem; color: var(--text-secondary);">ID: <?php echo $room['room_id']; ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 500;"><?php echo htmlspecialchars($room['type_name']); ?></div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: var(--space-1);">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="12" cy="7" r="4"></circle>
                                        </svg>
                                        <span><?php echo $room['max_occupancy']; ?> guests</span>
                                    </div>
                                </td>
                                <td>
                                    <strong style="color: var(--gold-accent);"><?php echo formatCurrency($room['price_per_night']); ?></strong>
                                </td>
                                <td>Floor <?php echo htmlspecialchars($room['floor_number']); ?></td>
                                <td>
                                    <?php
                                    $statusColors = [
                                        'available' => 'success',
                                        'occupied' => 'warning',
                                        'maintenance' => 'info',
                                        'unavailable' => 'danger'
                                    ];
                                    $statusColor = $statusColors[strtolower($room['status'])] ?? 'secondary';
                                    ?>
                                    <span class="badge badge-<?php echo $statusColor; ?>">
                                        <?php echo ucfirst($room['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: var(--space-2);">
                                        <a href="room-edit.php?id=<?php echo $room['room_id']; ?>" class="btn btn-secondary btn-sm">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                            </svg>
                                            Edit
                                        </a>
                                        <button onclick="changeRoomStatus(<?php echo $room['room_id']; ?>, '<?php echo $room['status']; ?>')" 
                                                class="btn btn-secondary btn-sm">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <polyline points="1 4 1 10 7 10"></polyline>
                                                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                                            </svg>
                                            Status
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <path d="M9 22V12h6v10"></path>
                    </svg>
                </div>
                <h3 class="empty-state-title">No rooms found</h3>
                <p class="empty-state-message">Start by adding your first room to the hotel.</p>
                <a href="room-create.php" class="btn btn-primary" style="margin-top: var(--space-4);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    Add First Room
                </a>
            </div>
        <?php endif; ?>
    </div>

</main>

<!-- Room Status Change Modal -->
<div id="statusModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Change Room Status</h3>
            <button class="modal-close" onclick="closeStatusModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="statusForm" method="POST" action="includes/update-room-status.php">
                <input type="hidden" name="room_id" id="statusRoomId">
                
                <div class="form-group">
                    <label class="form-label">New Status</label>
                    <select name="status" id="statusSelect" class="form-select" required>
                        <option value="available">Available</option>
                        <option value="occupied">Occupied</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="unavailable">Unavailable</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeStatusModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Filter rooms by status
let activeFilter = 'all';

function filterRooms(status) {
    activeFilter = status;
    const rows = document.querySelectorAll('#roomsTable tbody tr');
    
    // Update button states
    document.querySelectorAll('[id^="filter-"]').forEach(btn => {
        btn.classList.remove('active');
    });
    document.getElementById('filter-' + status).classList.add('active');
    
    // Filter rows
    rows.forEach(row => {
        const rowStatus = row.getAttribute('data-status');
        if (status === 'all' || rowStatus === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Room status modal
function changeRoomStatus(roomId, currentStatus) {
    document.getElementById('statusRoomId').value = roomId;
    document.getElementById('statusSelect').value = currentStatus;
    document.getElementById('statusModal').classList.add('active');
}

function closeStatusModal() {
    document.getElementById('statusModal').classList.remove('active');
}

// Initialize - set all filter as active
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('filter-all').classList.add('active');
});
</script>

<?php
// Include footer component
include_once '../components/layout/manager-footer.php';
?>
