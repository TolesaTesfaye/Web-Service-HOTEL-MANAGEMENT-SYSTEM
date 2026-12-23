<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('manager');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Get manager's hotel
$hotel = getManagerCurrentHotel($currentUser['user_id']);

if (!$hotel) {
    header('Location: dashboard.php');
    exit();
}

// Get room ID
$roomId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($roomId <= 0) {
    setFlashMessage('error', 'Invalid room ID');
    header('Location: rooms.php');
    exit();
}

// Get room data and verify it belongs to manager's hotel
$stmt = $conn->prepare("SELECT r.*, rt.type_name 
                        FROM rooms r
                        JOIN room_types rt ON r.room_type_id = rt.room_type_id
                        WHERE r.room_id = ? AND r.hotel_id = ?");
$stmt->execute([$roomId, $hotel['hotel_id']]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$room) {
    setFlashMessage('error', 'Room not found or access denied');
    header('Location: rooms.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $price = floatval($_POST['price_per_night'] ?? 0);
    $status = $_POST['status'] ?? 'available';
    
    if ($price <= 0) {
        $error = 'Price must be greater than 0';
    } elseif (!in_array($status, ['available', 'occupied', 'maintenance'])) {
        $error = 'Invalid status';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE rooms SET price_per_night = ?, status = ? WHERE room_id = ?");
            if ($stmt->execute([$price, $status, $roomId])) {
                logActivity($currentUser['user_id'], 'UPDATE_ROOM', "Updated room {$room['room_number']} (ID: $roomId)");
                setFlashMessage('success', 'Room updated successfully!');
                header('Location: rooms.php');
                exit();
            } else {
                $error = 'Failed to update room';
            }
        } catch (Exception $e) {
            $error = 'Failed to update room. Please try again.';
            error_log("Room update error: " . $e->getMessage());
        }
    }
}

$pageTitle = 'Edit Room';
$pageDescription = 'Update room pricing and availability';
$customCSS = ['../assets/css/manager-dashboard.css'];

include_once '../components/layout/manager-header.php';
include_once '../components/layout/manager-sidebar.php';
include_once '../components/layout/manager-topbar.php';
?>

<main class="main-content manager-dashboard" id="main-content">
    <div class="page-header">
        <div class="page-header-left">
            <h1 class="page-title">Edit Room</h1>
            <p class="page-subtitle">Update pricing and availability for room <?php echo htmlspecialchars($room['room_number']); ?></p>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error" style="margin-bottom: var(--space-6);">
            <div class="alert-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <div class="alert-message"><?php echo htmlspecialchars($error); ?></div>
        </div>
    <?php endif; ?>

    <section class="content-card" style="max-width: 760px;">
        <form method="POST" action="">
            <div class="form-group">
                <label class="form-label" for="room_number">Room Number</label>
                <input class="form-input" type="text" id="room_number" value="<?php echo htmlspecialchars($room['room_number']); ?>" disabled>
                <span class="form-help">Room number cannot be changed</span>
            </div>

            <div class="form-group">
                <label class="form-label" for="room_type">Room Type</label>
                <input class="form-input" type="text" id="room_type" value="<?php echo htmlspecialchars($room['type_name']); ?>" disabled>
                <span class="form-help">Room type cannot be changed</span>
            </div>

            <div class="form-group">
                <label class="form-label required" for="price_per_night">Price Per Night (ETB)</label>
                <input class="form-input" type="number" id="price_per_night" name="price_per_night" step="0.01" min="0" required
                       value="<?php echo isset($_POST['price_per_night']) ? htmlspecialchars($_POST['price_per_night']) : $room['price_per_night']; ?>">
                <span class="form-help">Current rate for this room</span>
            </div>

            <div class="form-group">
                <label class="form-label required" for="status">Room Status</label>
                <select class="form-select" id="status" name="status" required>
                    <?php
                    $selectedStatus = isset($_POST['status']) ? $_POST['status'] : $room['status'];
                    ?>
                    <option value="available" <?php echo $selectedStatus === 'available' ? 'selected' : ''; ?>>Available</option>
                    <option value="occupied" <?php echo $selectedStatus === 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                    <option value="maintenance" <?php echo $selectedStatus === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                </select>
                <span class="form-help">Update room availability status</span>
            </div>

            <div class="flex-row" style="margin-top: var(--space-6);">
                <button type="submit" class="btn btn-primary">Update Room</button>
                <a href="rooms.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </section>
</main>

<?php include_once '../components/layout/manager-footer.php'; ?>
