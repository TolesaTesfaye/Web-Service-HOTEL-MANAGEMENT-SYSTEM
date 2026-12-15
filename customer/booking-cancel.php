<?php
require_once '../includes/functions.php';
require_once '../classes/Database.php';
requireRole('customer');

$db = new Database();
$conn = $db->getConnection();
$currentUser = getCurrentUser();

// Get booking ID
$bookingId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($bookingId <= 0) {
    setFlashMessage('error', 'Invalid booking ID');
    header('Location: bookings.php');
    exit();
}

// Get booking and verify ownership
$stmt = $conn->prepare("SELECT * FROM bookings WHERE booking_id = ? AND customer_id = ?");
$stmt->execute([$bookingId, $currentUser['user_id']]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    setFlashMessage('error', 'Booking not found or access denied');
    header('Location: bookings.php');
    exit();
}

// Check if cancellable
if (!in_array($booking['booking_status'], ['pending', 'confirmed'])) {
    setFlashMessage('error', 'This booking cannot be cancelled');
    header('Location: bookings.php');
    exit();
}

// Cancel booking
try {
    $stmt = $conn->prepare("UPDATE bookings SET booking_status = 'cancelled' WHERE booking_id = ?");
    if ($stmt->execute([$bookingId])) {
        logActivity($currentUser['user_id'], 'CANCEL_BOOKING', "Cancelled booking #$bookingId");
        setFlashMessage('success', 'Booking cancelled successfully');
    } else {
        setFlashMessage('error', 'Failed to cancel booking');
    }
} catch (Exception $e) {
    setFlashMessage('error', 'Failed to cancel booking. Please try again.');
    error_log("Booking cancellation error: " . $e->getMessage());
}

header('Location: bookings.php');
exit();
