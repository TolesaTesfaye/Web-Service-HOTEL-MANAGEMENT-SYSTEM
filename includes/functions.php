<?php
/**
 * Helper Functions for Authentication and General Use
 */

require_once __DIR__ . '/../classes/Database.php';

/**
 * Start session if not already started
 */
function initSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    initSession();
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    initSession();
    return isLoggedIn() && $_SESSION['role'] === $role;
}

/**
 * Require login - redirect to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /HotelManagementSystem/auth/login.php');
        exit();
    }
}

/**
 * Require specific role - redirect if user doesn't have permission
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        header('Location: /HotelManagementSystem/auth/unauthorized.php');
        exit();
    }
}

/**
 * Get current user data from session
 */
function getCurrentUser() {
    initSession();
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role'],
        'full_name' => $_SESSION['full_name'] ?? '',
        'email' => $_SESSION['email'] ?? ''
    ];
}

/**
 * Redirect based on user role
 */
function redirectByRole() {
    initSession();
    if (!isLoggedIn()) {
        header('Location: /HotelManagementSystem/auth/login.php');
        exit();
    }
    
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: /HotelManagementSystem/admin/dashboard.php');
            break;
        case 'manager':
            header('Location: /HotelManagementSystem/manager/dashboard.php');
            break;
        case 'customer':
            header('Location: /HotelManagementSystem/customer/dashboard.php');
            break;
        default:
            header('Location: /HotelManagementSystem/index.php');
    }
    exit();
}

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email format
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (Ethiopian format)
 */
function isValidPhone($phone) {
    // Ethiopian phone format: +251XXXXXXXXX or 09XXXXXXXX or 07XXXXXXXX
    $pattern = '/^(\+251|0)?[79]\d{8}$/';
    return preg_match($pattern, $phone);
}

/**
 * Generate CSRF token
 */
function generateCsrfToken() {
    initSession();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken($token) {
    initSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Format currency (Ethiopian Birr)
 */
function formatCurrency($amount) {
    return number_format($amount, 2) . ' ETB';
}

/**
 * Calculate nights between two dates
 */
function calculateNights($checkIn, $checkOut) {
    $start = new DateTime($checkIn);
    $end = new DateTime($checkOut);
    $diff = $start->diff($end);
    return $diff->days;
}

/**
 * Flash message functions
 */
function setFlashMessage($type, $message) {
    initSession();
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage() {
    initSession();
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Log user activity (for security audit)
 */
function logActivity($userId, $action, $description) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $query = "INSERT INTO activity_logs (user_id, action, description, ip_address, created_at) 
                  VALUES (?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($query);
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $stmt->execute([$userId, $action, $description, $ipAddress]);
    } catch (Exception $e) {
        // Silently fail - logging shouldn't break the application
        error_log("Activity logging failed: " . $e->getMessage());
    }
}
