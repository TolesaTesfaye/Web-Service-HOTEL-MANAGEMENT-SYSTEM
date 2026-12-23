<?php
/**
 * LUXESTAY Manager Amenities Management
 * Manage hotel amenities and facilities
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('manager');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Page configuration
$pageTitle = 'Amenities';
$pageDescription = 'Manage hotel amenities and facilities';
$customCSS = ['../assets/css/manager-dashboard.css', '../assets/css/manager-amenities.css'];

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

// Get hotel amenities
$stmt = $conn->prepare("SELECT ha.*, a.amenity_name, a.icon, a.description
                        FROM hotel_amenities ha
                        JOIN amenities a ON ha.amenity_id = a.amenity_id
                        WHERE ha.hotel_id = ?
                        ORDER BY a.amenity_name");
$stmt->execute([$hotel['hotel_id']]);
$hotelAmenities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all available amenities
$stmt = $conn->query("SELECT * FROM amenities ORDER BY amenity_name");
$allAmenities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Since schema doesn't have category, we'll group them manually by type
$amenitiesByCategory = [
    'General' => [],
    'Services' => [],
    'Facilities' => []
];

foreach ($hotelAmenities as $amenity) {
    // Categorize based on amenity name keywords
    $name = strtolower($amenity['amenity_name']);
    if (strpos($name, 'wifi') !== false || strpos($name, 'parking') !== false) {
        $amenitiesByCategory['General'][] = $amenity;
    } elseif (strpos($name, 'room service') !== false || strpos($name, 'restaurant') !== false || 
              strpos($name, 'laundry') !== false || strpos($name, 'shuttle') !== false) {
        $amenitiesByCategory['Services'][] = $amenity;
    } else {
        $amenitiesByCategory['Facilities'][] = $amenity;
    }
}

// Include LUXESTAY layout components
include_once '../components/layout/manager-header.php';
include_once '../components/layout/manager-sidebar.php';
include_once '../components/layout/manager-topbar.php';
?>

<!-- Main Content -->
<main class="main-content manager-amenities" id="main-content">
    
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
            <h1 class="page-title">Amenities & Facilities</h1>
            <p class="page-subtitle">Manage amenities available at <?php echo htmlspecialchars($hotel['hotel_name']); ?></p>
        </div>
        <div class="page-actions">
            <button onclick="showAddAmenityModal()" class="btn btn-primary">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Add Amenity
            </button>
        </div>
    </div>

    <!-- Amenities Grid -->
    <?php
    $categories = ['General', 'Services', 'Facilities'];
    foreach ($categories as $category):
        if (!isset($amenitiesByCategory[$category]) || empty($amenitiesByCategory[$category])):
            continue;
        endif;
    ?>
        <div class="card" style="margin-bottom: var(--space-6);">
            <div class="card-header" style="margin-bottom: var(--space-4); padding-bottom: var(--space-3); border-bottom: 1px solid var(--border-color);">
                <h2 style="font-size: 1.125rem; font-weight: 600; color: var(--text-primary);">
                    <?php echo htmlspecialchars($category); ?>
                </h2>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: var(--space-4);">
                <?php foreach ($amenitiesByCategory[$category] as $amenity): ?>
                    <div class="amenity-card" style="display: flex; align-items: center; justify-content: space-between; padding: var(--space-4); background: var(--bg-hover); border-radius: var(--radius-md); transition: all 0.3s;">
                        <div style="display: flex; align-items: center; gap: var(--space-3);">
                            <div style="font-size: 1.5rem;">
                                <?php 
                                // Map icon names to emojis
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
                                echo $iconMap[$amenity['icon']] ?? '⭐';
                                ?>
                            </div>
                            <div>
                                <div style="font-weight: 500; color: var(--text-primary);"><?php echo htmlspecialchars($amenity['amenity_name']); ?></div>
                                <div style="font-size: 0.875rem; color: var(--text-secondary);"><?php echo htmlspecialchars($category); ?></div>
                            </div>
                        </div>
                        <button onclick="removeAmenity(<?php echo $amenity['amenity_id']; ?>)" 
                                class="btn-icon" title="Remove"
                                style="width: 32px; height: 32px; border-radius: var(--radius-sm); border: none; background: transparent; color: var(--error); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                            </svg>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if (count($hotelAmenities) === 0): ?>
        <div class="card">
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
                    </svg>
                </div>
                <h3 class="empty-state-title">No amenities added yet</h3>
                <p class="empty-state-message">Start adding amenities to showcase your hotel's facilities.</p>
                <button onclick="showAddAmenityModal()" class="btn btn-primary" style="margin-top: var(--space-4);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    Add First Amenity
                </button>
            </div>
        </div>
    <?php endif; ?>

</main>

<!-- Add Amenity Modal -->
<div id="addAmenityModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add Amenity</h3>
            <button class="modal-close" onclick="closeAddAmenityModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" action="includes/add-amenity.php">
                <input type="hidden" name="hotel_id" value="<?php echo $hotel['hotel_id']; ?>">
                
                <div class="form-group">
                    <label class="form-label">Select Amenity</label>
                    <select name="amenity_id" class="form-select" required onchange="updateAmenityPreview(this)">
                        <option value="">Choose an amenity...</option>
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
                        
                        foreach ($allAmenities as $amenity): 
                            $emoji = $iconMap[$amenity['icon']] ?? '⭐';
                        ?>
                            <option value="<?php echo $amenity['amenity_id']; ?>" 
                                    data-icon="<?php echo htmlspecialchars($emoji); ?>"
                                    data-name="<?php echo htmlspecialchars($amenity['amenity_name']); ?>">
                                <?php echo htmlspecialchars($emoji . ' ' . $amenity['amenity_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div id="amenityPreview" style="display: none; padding: var(--space-4); background: var(--bg-hover); border-radius: var(--radius-md); margin-top: var(--space-3);">
                    <div style="display: flex; align-items: center; gap: var(--space-3);">
                        <div id="previewIcon" style="font-size: 2rem;"></div>
                        <div>
                            <div style="font-weight: 600; color: var(--text-primary);" id="previewName"></div>
                            <div style="font-size: 0.875rem; color: var(--text-secondary);">Selected amenity</div>
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeAddAmenityModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Amenity</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Show add amenity modal
function showAddAmenityModal() {
    document.getElementById('addAmenityModal').classList.add('active');
}

// Close add amenity modal
function closeAddAmenityModal() {
    document.getElementById('addAmenityModal').classList.remove('active');
}

// Update amenity preview
function updateAmenityPreview(select) {
    const selectedOption = select.options[select.selectedIndex];
    const preview = document.getElementById('amenityPreview');
    
    if (selectedOption.value) {
        const icon = selectedOption.getAttribute('data-icon');
        const name = selectedOption.getAttribute('data-name');
        
        document.getElementById('previewIcon').textContent = icon;
        document.getElementById('previewName').textContent = name;
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
}

// Remove amenity
function removeAmenity(amenityId) {
    if (confirm('Are you sure you want to remove this amenity?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'includes/remove-amenity.php';
        
        const hotelIdInput = document.createElement('input');
        hotelIdInput.type = 'hidden';
        hotelIdInput.name = 'hotel_id';
        hotelIdInput.value = <?php echo $hotel['hotel_id']; ?>;
        
        const amenityIdInput = document.createElement('input');
        amenityIdInput.type = 'hidden';
        amenityIdInput.name = 'amenity_id';
        amenityIdInput.value = amenityId;
        
        form.appendChild(hotelIdInput);
        form.appendChild(amenityIdInput);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<style>
.amenity-card:hover {
    background: var(--bg-white);
    box-shadow: var(--shadow-sm);
    transform: translateY(-2px);
}

.btn-icon:hover {
    background: var(--error-light);
}
</style>

<?php
// Include footer component
include_once '../components/layout/manager-footer.php';
?>
