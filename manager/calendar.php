<?php
/**
 * LUXESTAY Manager Calendar View
 * Interactive calendar showing bookings and room availability
 */

require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('manager');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Page configuration
$pageTitle = 'Calendar';
$pageDescription = 'View bookings in calendar format';

// Get manager's hotel
$stmt = $conn->prepare("SELECT * FROM hotels WHERE manager_id = ? LIMIT 1");
$stmt->execute([$currentUser['user_id']]);
$hotel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hotel) {
    header('Location: dashboard.php');
    exit();
}

// Get current month and year (or from query params)
$currentMonth = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$currentYear = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

// Validate month and year
if ($currentMonth < 1 || $currentMonth > 12) {
    $currentMonth = date('n');
}
if ($currentYear < 2020 || $currentYear > 2100) {
    $currentYear = date('Y');
}

$firstDayOfMonth = mktime(0, 0, 0, $currentMonth, 1, $currentYear);
$daysInMonth = date('t', $firstDayOfMonth);
$firstDayWeekday = date('w', $firstDayOfMonth);

$monthName = date('F', $firstDayOfMonth);

// Get all bookings for this month
$startDate = date('Y-m-01', $firstDayOfMonth);
$endDate = date('Y-m-t', $firstDayOfMonth);

$stmt = $conn->prepare("SELECT b.*, u.full_name as customer_name, r.room_number, rt.type_name
                        FROM bookings b
                        LEFT JOIN users u ON b.customer_id = u.user_id
                        JOIN rooms r ON b.room_id = r.room_id
                        JOIN room_types rt ON r.room_type_id = rt.room_type_id
                        WHERE r.hotel_id = ?
                        AND (
                            (b.check_in_date >= ? AND b.check_in_date <= ?)
                            OR (b.check_out_date >= ? AND b.check_out_date <= ?)
                            OR (b.check_in_date <= ? AND b.check_out_date >= ?)
                        )
                        AND b.booking_status IN ('confirmed', 'pending')
                        ORDER BY b.check_in_date");
$stmt->execute([
    $hotel['hotel_id'],
    $startDate, $endDate,
    $startDate, $endDate,
    $startDate, $endDate
]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organize bookings by date
$bookingsByDate = [];
foreach ($bookings as $booking) {
    $checkIn = new DateTime($booking['check_in_date']);
    $checkOut = new DateTime($booking['check_out_date']);
    
    // Create date range
    $period = new DatePeriod(
        $checkIn,
        new DateInterval('P1D'),
        $checkOut
    );
    
    foreach ($period as $date) {
        $dateKey = $date->format('Y-m-d');
        if (!isset($bookingsByDate[$dateKey])) {
            $bookingsByDate[$dateKey] = [];
        }
        $bookingsByDate[$dateKey][] = $booking;
    }
}

// Calculate previous and next month
$prevMonth = $currentMonth - 1;
$prevYear = $currentYear;
if ($prevMonth < 1) {
    $prevMonth = 12;
    $prevYear--;
}

$nextMonth = $currentMonth + 1;
$nextYear = $currentYear;
if ($nextMonth > 12) {
    $nextMonth = 1;
    $nextYear++;
}

// Include LUXESTAY layout components
include_once '../components/layout/manager-header.php';
include_once '../components/layout/manager-sidebar.php';
include_once '../components/layout/manager-topbar.php';
?>

<style>
.calendar-container {
    background: var(--bg-white);
    border-radius: var(--radius-lg);
    padding: var(--space-6);
    box-shadow: var(--shadow-sm);
}

.calendar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--space-6);
}

.calendar-nav {
    display: flex;
    gap: var(--space-2);
}

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 1px;
    background: var(--border-color);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-md);
    overflow: hidden;
}

.calendar-day-header {
    background: var(--primary-navy);
    color: white;
    padding: var(--space-3);
    text-align: center;
    font-weight: 600;
    font-size: 0.875rem;
}

.calendar-day {
    background: var(--bg-white);
    min-height: 120px;
    padding: var(--space-2);
    position: relative;
    transition: background 0.2s;
}

.calendar-day:hover {
    background: var(--bg-hover);
}

.calendar-day.other-month {
    background: #fafafa;
    color: var(--text-light);
}

.calendar-day.today {
    background: rgba(201, 164, 92, 0.1);
}

.day-number {
    font-weight: 600;
    font-size: 0.875rem;
    color: var(--text-primary);
    margin-bottom: var(--space-2);
}

.calendar-day.today .day-number {
    display: inline-block;
    background: var(--gold-accent);
    color: white;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    text-align: center;
    line-height: 28px;
}

.booking-indicator {
    font-size: 0.75rem;
    padding: 2px 6px;
    border-radius: 4px;
    margin-bottom: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    cursor: pointer;
    transition: all 0.2s;
}

.booking-indicator:hover {
    transform: translateY(-1px);
    box-shadow: var(--shadow-sm);
}

.booking-confirmed {
    background: var(--info-light);
    color: var(--info-dark);
    border-left: 3px solid var(--info);
}

.booking-pending {
    background: var(--warning-light);
    color: var(--warning-dark);
    border-left: 3px solid var(--warning);
}

.legend {
    display: flex;
    gap: var(--space-4);
    padding: var(--space-4);
    background: var(--bg-hover);
    border-radius: var(--radius-md);
    margin-top: var(--space-4);
    flex-wrap: wrap;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    font-size: 0.875rem;
}

.legend-box {
    width: 20px;
    height: 20px;
    border-radius: 4px;
}
</style>

<!-- Main Content -->
<main class="main-content" id="main-content">
    
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1 class="page-title">Booking Calendar</h1>
            <p class="page-subtitle">View upcoming bookings for <?php echo htmlspecialchars($hotel['hotel_name']); ?></p>
        </div>
        <div class="page-actions">
            <a href="bookings.php" class="btn btn-secondary">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="8" y1="6" x2="21" y2="6"></line>
                    <line x1="8" y1="12" x2="21" y2="12"></line>
                    <line x1="8" y1="18" x2="21" y2="18"></line>
                    <line x1="3" y1="6" x2="3.01" y2="6"></line>
                    <line x1="3" y1="12" x2="3.01" y2="12"></line>
                    <line x1="3" y1="18" x2="3.01" y2="18"></line>
                </svg>
                List View
            </a>
        </div>
    </div>

    <!-- Calendar -->
    <div class="calendar-container">
        <div class="calendar-header">
            <h2 style="font-size: 1.5rem; font-weight: 600; color: var(--primary-navy);">
                <?php echo $monthName . ' ' . $currentYear; ?>
            </h2>
            <div class="calendar-nav">
                <a href="?month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>" class="btn btn-secondary">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                    Previous
                </a>
                <a href="calendar.php" class="btn btn-secondary">Today</a>
                <a href="?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>" class="btn btn-secondary">
                    Next
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </a>
            </div>
        </div>

        <div class="calendar-grid">
            <!-- Day headers -->
            <div class="calendar-day-header">Sun</div>
            <div class="calendar-day-header">Mon</div>
            <div class="calendar-day-header">Tue</div>
            <div class="calendar-day-header">Wed</div>
            <div class="calendar-day-header">Thu</div>
            <div class="calendar-day-header">Fri</div>
            <div class="calendar-day-header">Sat</div>

            <?php
            // Add empty cells for days before the first day of the month
            for ($i = 0; $i < $firstDayWeekday; $i++) {
                echo '<div class="calendar-day other-month"></div>';
            }

            // Add cells for each day of the month
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $dateKey = sprintf('%04d-%02d-%02d', $currentYear, $currentMonth, $day);
                $isToday = ($dateKey === date('Y-m-d'));
                $todayClass = $isToday ? 'today' : '';
                
                echo '<div class="calendar-day ' . $todayClass . '">';
                echo '<div class="day-number">' . $day . '</div>';
                
                // Show bookings for this day
                if (isset($bookingsByDate[$dateKey])) {
                    $dayBookings = array_slice($bookingsByDate[$dateKey], 0, 3); // Show max 3
                    foreach ($dayBookings as $booking) {
                        $statusClass = $booking['booking_status'] === 'confirmed' ? 'booking-confirmed' : 'booking-pending';
                        echo '<div class="booking-indicator ' . $statusClass . '" title="' . 
                             htmlspecialchars($booking['customer_name'] . ' - Room ' . $booking['room_number']) . '">';
                        echo 'Room ' . htmlspecialchars($booking['room_number']);
                        echo '</div>';
                    }
                    
                    if (count($bookingsByDate[$dateKey]) > 3) {
                        $remaining = count($bookingsByDate[$dateKey]) - 3;
                        echo '<div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 2px;">+' . $remaining . ' more</div>';
                    }
                }
                
                echo '</div>';
            }

            // Add empty cells to complete the last row
            $totalCells = $firstDayWeekday + $daysInMonth;
            $remainingCells = (7 - ($totalCells % 7)) % 7;
            for ($i = 0; $i < $remainingCells; $i++) {
                echo '<div class="calendar-day other-month"></div>';
            }
            ?>
        </div>

        <!-- Legend -->
        <div class="legend">
            <div class="legend-item">
                <div class="legend-box" style="background: var(--info-light); border-left: 3px solid var(--info);"></div>
                <span>Confirmed Booking</span>
            </div>
            <div class="legend-item">
                <div class="legend-box" style="background: var(--warning-light); border-left: 3px solid var(--warning);"></div>
                <span>Pending Booking</span>
            </div>
            <div class="legend-item">
                <div class="legend-box" style="background: rgba(201, 164, 92, 0.2); border: 2px solid var(--gold-accent);"></div>
                <span>Today</span>
            </div>
        </div>
    </div>

</main>

<?php
// Include footer component
include_once '../components/layout/manager-footer.php';
?>
