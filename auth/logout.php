<?php
require_once '../includes/functions.php';

initSession();

// Log the logout activity if user is logged in
if (isLoggedIn()) {
    $userId = $_SESSION['user_id'];
    logActivity($userId, 'LOGOUT', 'User logged out');
}

// Destroy all session data
session_unset();
session_destroy();

// Redirect to login page with success message
session_start();
setFlashMessage('success', 'You have been successfully logged out.');
header('Location: login.php');
exit();
