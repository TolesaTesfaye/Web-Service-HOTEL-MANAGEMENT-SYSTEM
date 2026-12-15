<?php
require_once '../includes/functions.php';
require_once '../classes/User.php';
requireRole('admin');

$currentUser = getCurrentUser();
$userObj = new User();

// Get user ID
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($userId <= 0) {
    setFlashMessage('error', 'Invalid user ID');
    header('Location: users.php');
    exit();
}

// Prevent deleting yourself
if ($userId == $currentUser['user_id']) {
    setFlashMessage('error', 'You cannot delete your own account');
    header('Location: users.php');
    exit();
}

// Get user data
$userData = $userObj->getUserById($userId);

if (!$userData) {
    setFlashMessage('error', 'User not found');
    header('Location: users.php');
    exit();
}

try {
    if ($userObj->delete($userId)) {
        logActivity($currentUser['user_id'], 'DELETE_USER', "Deleted user: {$userData['username']} (ID: $userId)");
        setFlashMessage('success', 'User deleted successfully!');
    } else {
        setFlashMessage('error', 'Failed to delete user. Please try again.');
    }
} catch (Exception $e) {
    setFlashMessage('error', 'Failed to delete user. User may have related records.');
    error_log("User deletion error: " . $e->getMessage());
}

header('Location: users.php');
exit();
