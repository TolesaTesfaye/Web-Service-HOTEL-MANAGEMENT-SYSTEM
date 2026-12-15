<?php
/**
 * Cancel Booking Handler
 */

require_once '../../includes/functions.php';
require_once '../../classes/Database.php';

// Must be logged in as customer
requireLogin();
requireRole('customer');

$currentUser = getCurrentUser();

if (!isset($_GET['id'])) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid booking ID.'];
    header('Location: ../bookings.php');
    exit;
}

$bookingId = $_GET['id'];

$db = new Database();
$conn = $db->getConnection();

try {
    $conn->beginTransaction();

    // Get booking details
    $stmt = $conn->prepare("SELECT b.*, r.room_id 
                           FROM bookings b 
                           JOIN rooms r ON b.room_id = r.room_id
                           WHERE b.booking_id = ? AND b.customer_id = ?");
    $stmt->execute([$bookingId, $currentUser['user_id']]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        throw new Exception('Booking not found.');
    }

    // Check if booking can be cancelled
    if (!in_array($booking['booking_status'], ['confirmed', 'pending'])) {
        throw new Exception('This booking cannot be cancelled.');
    }

    // Update booking status
    $stmt = $conn->prepare("UPDATE bookings SET booking_status = 'cancelled' WHERE booking_id = ?");
    $stmt->execute([$bookingId]);

    // Update room status back to available
    $stmt = $conn->prepare("UPDATE rooms SET status = 'available' WHERE room_id = ?");
    $stmt->execute([$booking['room_id']]);

    $conn->commit();

    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Booking cancelled successfully. The room is now available for other guests.'];

} catch (Exception $e) {
    $conn->rollBack();
    $_SESSION['flash'] = ['type' => 'error', 'message' => $e->getMessage()];
}

header('Location: ../bookings.php');
exit;
