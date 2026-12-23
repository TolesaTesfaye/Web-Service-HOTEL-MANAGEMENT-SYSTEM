<?php
/**
 * LUXESTAY Manager Hotel Information
 * View detailed hotel information
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('manager');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Page configuration
$pageTitle = 'Hotel Information';
$pageDescription = 'View hotel details and information';
$customCSS = ['../assets/css/manager-dashboard.css', '../assets/css/manager-hotel-info.css'];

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

// Get hotel amenities
$stmt = $conn->prepare("SELECT a.* FROM amenities a
                        JOIN hotel_amenities ha ON a.amenity_id = ha.amenity_id
                        WHERE ha.hotel_id = ?
                        ORDER BY a.amenity_name");
$stmt->execute([$hotel['hotel_id']]);
$amenities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats = [];

// Total rooms
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM rooms WHERE hotel_id = ?");
$stmt->execute([$hotel['hotel_id']]);
$stats['total_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total bookings
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings b
                       JOIN rooms r ON b.room_id = r.room_id
                       WHERE r.hotel_id = ?");
$stmt->execute([$hotel['hotel_id']]);
$stats['total_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Include LUXESTAY layout components
include_once '../components/layout/manager-header.php';
include_once '../components/layout/manager-sidebar.php';
include_once '../components/layout/manager-topbar.php';
?>

<!-- Main Content -->
<main class="main-content manager-hotel-info" id="main-content">
    
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1 class="page-title">Hotel Information</h1>
            <p class="page-subtitle">View and manage your hotel details</p>
        </div>
    </div>

    <!-- Hotel Header Card -->
    <div class="card" style="margin-bottom: var(--space-6); background: linear-gradient(135deg, var(--primary-navy) 0%, #1a3a5a 100%); color: white;">
        <div style="display: flex; align-items: start; gap: var(--space-6); flex-wrap: wrap;">
            <div style="width: 80px; height: 80px; background: var(--gold-accent); border-radius: var(--radius-xl); display: flex; align-items: center; justify-content: center; font-size: 2.5rem; flex-shrink: 0;">
                🏨
            </div>
            <div style="flex: 1; min-width: 300px;">
                <h2 style="font-size: 2rem; margin-bottom: var(--space-2); color: white; font-weight: 700;">
                    <?php echo htmlspecialchars($hotel['hotel_name']); ?>
                </h2>
                <div style="display: flex; align-items: center; gap: var(--space-4); flex-wrap: wrap; color: rgba(255,255,255,0.9);">
                    <div style="display: flex; align-items: center; gap: var(--space-2);">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <span><?php echo htmlspecialchars($hotel['city']); ?>, <?php echo htmlspecialchars($hotel['country']); ?></span>
                    </div>
                    <div style="color: var(--gold-accent); font-size: 1.25rem;">
                        <?php echo str_repeat('⭐', $hotel['star_rating'] ?? 0); ?>
                    </div>
                    <?php if ($hotel['status'] === 'active'): ?>
                        <span class="badge" style="background: var(--success-light); color: var(--success-dark); padding: 6px 12px;">Active</span>
                    <?php endif; ?>
                </div>
            </div>
            <div style="display: flex; gap: var(--space-4); flex-wrap: wrap;">
                <div style="text-align: center; padding: var(--space-4); background: rgba(255,255,255,0.1); border-radius: var(--radius-lg); min-width: 100px;">
                    <div style="font-size: 2rem; font-weight: 700; color: var(--gold-accent);"><?php echo $stats['total_rooms']; ?></div>
                    <div style="font-size: 0.875rem; color: rgba(255,255,255,0.8);">Total Rooms</div>
                </div>
                <div style="text-align: center; padding: var(--space-4); background: rgba(255,255,255,0.1); border-radius: var(--radius-lg); min-width: 100px;">
                    <div style="font-size: 2rem; font-weight: 700; color: var(--gold-accent);"><?php echo $stats['total_bookings']; ?></div>
                    <div style="font-size: 0.875rem; color: rgba(255,255,255,0.8);">Total Bookings</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hotel Details Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: var(--space-6); margin-bottom: var(--space-6);">
        
        <!-- Contact Information -->
        <div class="card">
            <div style="display: flex; align-items: center; gap: var(--space-3); margin-bottom: var(--space-5);">
                <div style="width: 48px; height: 48px; background: var(--info-light); color: var(--info); border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                    </svg>
                </div>
                <div>
                    <h3 style="font-size: 1.125rem; font-weight: 600; color: var(--text-primary);">Contact Information</h3>
                </div>
            </div>
            
            <div style="display: flex; flex-direction: column; gap: var(--space-4);">
                <div>
                    <label style="font-size: 0.875rem; color: var(--text-secondary); margin-bottom: var(--space-1); display: block;">Phone Number</label>
                    <div style="font-weight: 500; color: var(--text-primary); display: flex; align-items: center; gap: var(--space-2);">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                        <?php echo htmlspecialchars($hotel['phone'] ?? 'Not provided'); ?>
                    </div>
                </div>
                
                <div>
                    <label style="font-size: 0.875rem; color: var(--text-secondary); margin-bottom: var(--space-1); display: block;">Email Address</label>
                    <div style="font-weight: 500; color: var(--text-primary); display: flex; align-items: center; gap: var(--space-2); word-break: break-all;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        <?php echo htmlspecialchars($hotel['email'] ?? 'Not provided'); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Location Information -->
        <div class="card">
            <div style="display: flex; align-items: center; gap: var(--space-3); margin-bottom: var(--space-5);">
                <div style="width: 48px; height: 48px; background: var(--success-light); color: var(--success); border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                </div>
                <div>
                    <h3 style="font-size: 1.125rem; font-weight: 600; color: var(--text-primary);">Location</h3>
                </div>
            </div>
            
            <div style="display: flex; flex-direction: column; gap: var(--space-4);">
                <div>
                    <label style="font-size: 0.875rem; color: var(--text-secondary); margin-bottom: var(--space-1); display: block;">Full Address</label>
                    <div style="font-weight: 500; color: var(--text-primary);">
                        <?php echo htmlspecialchars($hotel['address'] ?? 'Not provided'); ?>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-3);">
                    <div>
                        <label style="font-size: 0.875rem; color: var(--text-secondary); margin-bottom: var(--space-1); display: block;">City</label>
                        <div style="font-weight: 500; color: var(--text-primary);">
                            <?php echo htmlspecialchars($hotel['city']); ?>
                        </div>
                    </div>
                    <div>
                        <label style="font-size: 0.875rem; color: var(--text-secondary); margin-bottom: var(--space-1); display: block;">Country</label>
                        <div style="font-weight: 500; color: var(--text-primary);">
                            <?php echo htmlspecialchars($hotel['country']); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Description -->
    <div class="card" style="margin-bottom: var(--space-6);">
        <h3 style="font-size: 1.25rem; font-weight: 600; color: var(--text-primary); margin-bottom: var(--space-4);">Hotel Description</h3>
        <div style="line-height: 1.8; color: var(--text-secondary);">
            <?php echo nl2br(htmlspecialchars($hotel['description'] ?? 'No description available')); ?>
        </div>
    </div>

    <!-- Amenities -->
    <?php if (count($amenities) > 0): ?>
    <div class="card">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: var(--space-5);">
            <div>
                <h3 style="font-size: 1.25rem; font-weight: 600; color: var(--text-primary); margin-bottom: var(--space-1);">Hotel Amenities</h3>
                <p style="font-size: 0.875rem; color: var(--text-secondary);"><?php echo count($amenities); ?> amenities available</p>
            </div>
            <a href="amenities.php" class="btn btn-secondary">
                Manage Amenities
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: var(--space-4);">
            <?php 
            $iconMap = [
                'wifi' => '📶',
                'pool' => '🏊',
                'parking' => '🅿️',
                'restaurant' => '🍽️',
                'gym' => '💪',
                'spa' => '💆',
                'room-service' => '🛎️',
                'shuttle' => '🚐',
                'laundry' => '🧺',
                'conference' => '🏢'
            ];
            
            foreach ($amenities as $amenity): 
                $emoji = $iconMap[$amenity['icon']] ?? '⭐';
            ?>
                <div style="display: flex; align-items: center; gap: var(--space-3); padding: var(--space-4); background: var(--bg-hover); border-radius: var(--radius-md);">
                    <div style="font-size: 1.75rem;"><?php echo $emoji; ?></div>
                    <div>
                        <div style="font-weight: 500; color: var(--text-primary);"><?php echo htmlspecialchars($amenity['amenity_name']); ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-state-icon">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
                </svg>
            </div>
            <h3 class="empty-state-title">No amenities added</h3>
            <p class="empty-state-message">Add amenities to showcase your hotel's facilities.</p>
            <a href="amenities.php" class="btn btn-primary" style="margin-top: var(--space-4);">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Add Amenities
            </a>
        </div>
    </div>
    <?php endif; ?>

</main>

<?php
// Include footer component
include_once '../components/layout/manager-footer.php';
?>
