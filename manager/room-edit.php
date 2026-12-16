<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('manager');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Get manager's hotel
$stmt = $conn->prepare("SELECT * FROM hotels WHERE manager_id = ? LIMIT 1");
$stmt->execute([$currentUser['user_id']]);
$hotel = $stmt->fetch(PDO::FETCH_ASSOC);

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Room - Manager Panel</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }
        
        .header {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .card h2 {
            color: #333;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #11998e;
            box-shadow: 0 0 0 3px rgba(17, 153, 142, 0.1);
        }
        
        .form-group input:disabled {
            background: #e9ecef;
            cursor: not-allowed;
        }
        
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #999;
            font-size: 0.85em;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
            border: none;
            cursor: pointer;
            font-size: 1em;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(17, 153, 142, 0.3);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
    </style>
    <script src="../assets/js/theme-toggle.js" defer></script>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>✏️ Edit Room</h1>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <h2>Edit Room: <?php echo htmlspecialchars($room['room_number']); ?></h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Room Number</label>
                    <input type="text" value="<?php echo htmlspecialchars($room['room_number']); ?>" disabled>
                    <small>Room number cannot be changed</small>
                </div>
                
                <div class="form-group">
                    <label>Room Type</label>
                    <input type="text" value="<?php echo htmlspecialchars($room['type_name']); ?>" disabled>
                    <small>Room type cannot be changed</small>
                </div>
                
                <div class="form-group">
                    <label for="price_per_night">Price Per Night (ETB) <span style="color: #e74c3c;">*</span></label>
                    <input type="number" id="price_per_night" name="price_per_night" step="0.01" min="0" required
                           value="<?php echo isset($_POST['price_per_night']) ? htmlspecialchars($_POST['price_per_night']) : $room['price_per_night']; ?>">
                    <small>Current rate for this room</small>
                </div>
                
                <div class="form-group">
                    <label for="status">Room Status <span style="color: #e74c3c;">*</span></label>
                    <select id="status" name="status" required>
                        <?php
                        $selectedStatus = isset($_POST['status']) ? $_POST['status'] : $room['status'];
                        ?>
                        <option value="available" <?php echo $selectedStatus === 'available' ? 'selected' : ''; ?>>Available</option>
                        <option value="occupied" <?php echo $selectedStatus === 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                        <option value="maintenance" <?php echo $selectedStatus === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                    </select>
                    <small>Update room availability status</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Room</button>
                    <a href="rooms.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
